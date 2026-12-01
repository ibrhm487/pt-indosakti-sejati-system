<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\KitchenStatus;
use App\Enums\ReportStatus;
use App\Models\Brand;
use App\Models\Event;
use App\Models\EventReport;
use App\Models\Fjp;
use App\Models\Inventory;
use App\Models\KitchenRequest;
use App\Models\Product;
use App\Models\QuarterlyTarget;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_dashboard_scopes_event_and_report_stats_to_their_own_events(): void
    {
        $this->seedWorkspaceData();
        $team = User::where('email', 'team@indosakti.com')->firstOrFail();
        $pic = User::where('email', 'pic@indosakti.com')->firstOrFail();

        // An event the team is not assigned to, carrying a submitted report so
        // global counters would differ from scoped ones.
        $foreignEvent = $this->createEvent($pic, 'EVT-DASH-TEAM-FOREIGN');
        EventReport::create([
            'event_id' => $foreignEvent->id,
            'sampling_target' => 500,
            'actual_sampling' => 100,
            'status' => ReportStatus::SUBMITTED,
            'submitted_by' => $pic->id,
            'submitted_at' => now(),
        ]);

        $teamEvents = Event::whereHas('teamMembers', fn ($q) => $q->where('user_id', $team->id));
        $expectedEvents = (clone $teamEvents)->count();
        $expectedPending = EventReport::query()
            ->whereIn('event_id', (clone $teamEvents)->select('id'))
            ->where('status', ReportStatus::SUBMITTED)
            ->count();

        $response = $this->actingAs($team)->get(route('dashboard'));

        $response->assertOk();
        $stats = $response->inertiaProps('stats');

        $this->assertSame($expectedEvents, $stats['total_events']);
        $this->assertLessThan(Event::count(), $stats['total_events'], 'The team scope must be narrower than the company-wide event count.');
        $this->assertSame($expectedPending, $stats['pending_reports']);
        $this->assertLessThan(
            EventReport::where('status', ReportStatus::SUBMITTED)->count(),
            $stats['pending_reports'],
            'The team must not see company-wide report counters.',
        );

        // Cross-module counters outside the team's permissions must not leak.
        $this->assertArrayNotHasKey('mrv_pending', $stats);
        $this->assertArrayNotHasKey('kitchen_pending', $stats);
        $this->assertArrayNotHasKey('pending_permits', $stats);

        $this->assertSame([], $response->inertiaProps('schoolComparison'));
    }

    public function test_kitchen_role_dashboard_keeps_kitchen_status_cards(): void
    {
        $this->seedWorkspaceData();
        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();
        $pic = User::where('email', 'pic@indosakti.com')->firstOrFail();
        $kitchenStatuses = [
            KitchenStatus::PENDING,
            KitchenStatus::CONFIRMED,
            KitchenStatus::PREPARING,
            KitchenStatus::READY,
            KitchenStatus::DISPATCHED,
        ];
        $expectedCounts = [];

        foreach ($kitchenStatuses as $index => $status) {
            $expectedCounts[$status->value] = KitchenRequest::query()
                ->where('status', $status)
                ->count() + 1;
            $event = $this->createEvent($pic, 'EVT-DASH-KITCHEN-'.$index);
            $event->update(['jug_required' => true]);
            KitchenRequest::create([
                'event_id' => $event->id,
                'jug_quantity' => 1,
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($kitchenUser)
            ->get(route('dashboard'))
            ->assertOk();
        $stats = $response->inertiaProps('stats');

        foreach (['pending', 'kitchen_confirmed', 'preparing', 'ready', 'dispatched'] as $key) {
            $this->assertArrayHasKey($key, $stats);
        }

        foreach ($expectedCounts as $key => $expectedCount) {
            $statKey = $key === KitchenStatus::CONFIRMED->value
                ? 'kitchen_confirmed'
                : $key;
            $this->assertSame($expectedCount, $stats[$statKey]);
        }

        $this->assertArrayNotHasKey('pending_reports', $stats);
    }

    public function test_dashboard_for_each_fjp_view_role_uses_fjp_instead_of_event_counts(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-06-01 12:00:00');

        $fjpRows = [
            [Fjp::STATUS_PLAN, '2026-06-02', false],
            [Fjp::STATUS_CONFIRM, '2026-06-03', false],
            [Fjp::STATUS_DONE, '2026-05-30', false],
            [Fjp::STATUS_CANCEL, '2026-06-04', true],
        ];

        foreach ($fjpRows as $index => [$status, $eventDate, $isNonRegular]) {
            Fjp::create([
                'fjp_number' => 'FJP-DASHBOARD-ADMIN-'.($index + 1),
                'event_name' => 'FJP Dashboard Admin '.($index + 1),
                'event_date' => $eventDate,
                'status' => $status,
                'is_non_regular' => $isNonRegular,
            ]);
        }

        $this->createEvent(
            User::where('email', 'admin.event@indosakti.com')->firstOrFail(),
            'EVT-DASHBOARD-ADMIN-DECOY',
        );

        foreach ([
            'developer@indosakti.com',
            'admin@indosakti.com',
            'permitter@indosakti.com',
            'pic@indosakti.com',
            'admin.event@indosakti.com',
        ] as $email) {
            $this->app['auth']->forgetGuards();
            $response = $this->actingAs(User::where('email', $email)->firstOrFail())
                ->get(route('dashboard'));

            $response->assertOk();
            $stats = $response->inertiaProps('stats');

            $this->assertTrue($response->inertiaProps('fjpBasedStats'), "{$email} must use FJP-based event cards.");
            $this->assertSame(4, $stats['total_events']);
            $this->assertSame(1, $stats['active_events']);
            $this->assertSame(2, $stats['upcoming_events']);
            $this->assertSame(1, $stats['completed_events']);

            $juneTrend = collect($response->inertiaProps('trend'))->firstWhere('month', 'Jun 26');

            $this->assertNotNull($juneTrend);
            $this->assertSame(2, $juneTrend['total']);
        }
    }

    public function test_warehouse_dashboard_stock_cards_match_inventory_summary(): void
    {
        $this->seedWorkspaceData();
        $warehouseUser = User::where('email', 'warehouse@indosakti.com')->firstOrFail();

        $outOfStock = Product::create([
            'name' => 'Dashboard Out of Stock',
            'sku' => 'DASHBOARD-OUT-OF-STOCK',
            'minimum_stock' => 20,
        ]);
        Inventory::create([
            'product_id' => $outOfStock->id,
            'qty_on_hand' => 8,
            'qty_reserved' => 8,
        ]);

        $lowStock = Product::create([
            'name' => 'Dashboard Low Stock',
            'sku' => 'DASHBOARD-LOW-STOCK',
            'minimum_stock' => 20,
        ]);
        Inventory::create([
            'product_id' => $lowStock->id,
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
        ]);

        $dashboardResponse = $this->actingAs($warehouseUser)
            ->get(route('dashboard'))
            ->assertOk();
        $dashboardStats = $dashboardResponse->inertiaProps('stats');

        $inventoryResponse = $this->actingAs($warehouseUser)
            ->get(route('warehouse.inventory.index'))
            ->assertOk();
        $inventorySummary = $inventoryResponse->inertiaProps('summary');

        $this->assertSame($inventorySummary['total_products'], $dashboardStats['total_sku']);
        $this->assertSame($inventorySummary['low_stock'], $dashboardStats['low_stock']);
        $this->assertSame($inventorySummary['out_of_stock'], $dashboardStats['out_of_stock']);
        $this->assertGreaterThan(0, $dashboardStats['out_of_stock']);
    }

    public function test_pic_assigned_confirmed_regular_fjps_only_appear_on_the_matching_team_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-06-01 12:00:00');

        $teamOne = $this->createTeamUser(1);
        $teamTwo = $this->createTeamUser(2);
        $teamTen = $this->createTeamUser(10);

        $assignedFjp = Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-ASSIGNED',
            'event_name' => 'Sampling sekolah',
            'school_name' => 'SD Contoh',
            'event_date' => '2026-06-02',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => 'dashboard-shared-team',
            'team_group_label' => 'Tim 1',
            'pic_team_leader_name' => 'Nama Team Leader',
            'pic_spg_name' => 'Nama SPG',
        ]);

        $secondAssignedFjp = Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-ASSIGNED-2',
            'event_name' => 'Sampling sekolah kedua',
            'school_name' => 'SD Kedua',
            'event_date' => '2026-06-02',
            'start_time' => '13:00:00',
            'end_time' => '17:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => 'dashboard-shared-team',
            'team_group_label' => 'Tim 1',
        ]);

        $teamTwoFjp = Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-TEAM-2',
            'event_name' => 'Sampling Tim 2',
            'school_name' => 'SD Tim Dua',
            'event_date' => '2026-06-02',
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => 'dashboard-team-two',
            'team_group_label' => 'Tim 2',
            'pic_team_leader_name' => 'Ketua Tim Dua',
            'pic_spg_name' => 'SPG Tim Dua',
        ]);

        $teamTenFjp = Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-TEAM-10',
            'event_name' => 'Sampling Tim 10',
            'school_name' => 'SD Tim Sepuluh',
            'event_date' => '2026-06-02',
            'start_time' => '13:00:00',
            'end_time' => '16:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => 'dashboard-team-ten',
            'team_group_label' => 'Tim 10',
            'pic_team_leader_name' => 'Ketua Tim Sepuluh',
            'pic_spg_name' => 'SPG Tim Sepuluh',
        ]);

        Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-PLAN',
            'event_name' => 'FJP belum confirm',
            'event_date' => '2026-06-02',
            'status' => Fjp::STATUS_PLAN,
            'team_group_id' => 'dashboard-team-one-plan',
            'team_group_label' => 'Tim 1',
            'pic_team_leader_name' => 'Nama Team Leader',
            'pic_spg_name' => 'Nama SPG',
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-INCOMPLETE',
            'event_name' => 'FJP belum lengkap',
            'event_date' => '2026-06-02',
            'status' => Fjp::STATUS_CONFIRM,
            'team_group_id' => 'dashboard-team-one-incomplete',
            'team_group_label' => 'Tim 1',
            'pic_team_leader_name' => 'Nama Team Leader',
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-NON-REGULAR',
            'event_name' => 'FJP non-reguler',
            'event_date' => '2026-06-02',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => true,
            'team_group_id' => 'dashboard-team-one-non-regular',
            'team_group_label' => 'Tim 1',
            'pic_team_leader_name' => 'Nama Team Leader',
            'pic_spg_name' => 'Nama SPG',
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-PIC-PAST',
            'event_name' => 'FJP lampau',
            'event_date' => '2026-05-31',
            'status' => Fjp::STATUS_CONFIRM,
            'team_group_id' => 'dashboard-team-one-past',
            'team_group_label' => 'Tim 1',
            'pic_team_leader_name' => 'Nama Team Leader',
            'pic_spg_name' => 'Nama SPG',
        ]);

        $teamOneResponse = $this->actingAs($teamOne)->get(route('dashboard'));
        $teamOneResponse->assertOk();
        $this->assertSame(
            [[
                'id' => $assignedFjp->id,
                'team_group_label' => 'Tim 1',
                'event_date' => '2026-06-02',
                'team_leader_name' => 'Nama Team Leader',
                'spg_name' => 'Nama SPG',
                'schools' => [
                    [
                        'id' => $assignedFjp->id,
                        'fjp_number' => 'FJP-DASHBOARD-PIC-ASSIGNED',
                        'event_name' => 'SD Contoh',
                        'brand' => null,
                        'venue' => null,
                        'city' => null,
                        'start_time' => '08:00',
                        'end_time' => '12:00',
                    ],
                    [
                        'id' => $secondAssignedFjp->id,
                        'fjp_number' => 'FJP-DASHBOARD-PIC-ASSIGNED-2',
                        'event_name' => 'SD Kedua',
                        'brand' => null,
                        'venue' => null,
                        'city' => null,
                        'start_time' => '13:00',
                        'end_time' => '17:00',
                    ],
                ],
            ]],
            $teamOneResponse->inertiaProps('picAssignedRegularFjpGroups'),
        );

        $teamTwoResponse = $this->actingAs($teamTwo)->get(route('dashboard'));
        $teamTwoResponse->assertOk();
        $this->assertSame(
            [$teamTwoFjp->id],
            collect($teamTwoResponse->inertiaProps('picAssignedRegularFjpGroups'))
                ->flatMap(fn (array $group): array => array_column($group['schools'], 'id'))
                ->all(),
        );

        $teamTenResponse = $this->actingAs($teamTen)->get(route('dashboard'));
        $teamTenResponse->assertOk();
        $this->assertSame(
            [$teamTenFjp->id],
            collect($teamTenResponse->inertiaProps('picAssignedRegularFjpGroups'))
                ->flatMap(fn (array $group): array => array_column($group['schools'], 'id'))
                ->all(),
        );

        $unmappedTeamResponse = $this->actingAs(User::where('email', 'team@indosakti.com')->firstOrFail())
            ->get(route('dashboard'));
        $unmappedTeamResponse->assertOk();
        $this->assertSame([], $unmappedTeamResponse->inertiaProps('picAssignedRegularFjpGroups'));

        $picResponse = $this->actingAs(User::where('email', 'pic@indosakti.com')->firstOrFail())
            ->get(route('dashboard'));

        $picResponse->assertOk();
        $this->assertSame([], $picResponse->inertiaProps('picAssignedRegularFjpGroups'));
    }

    private function createTeamUser(int $teamNumber): User
    {
        $teamRole = Role::where('slug', 'team')->firstOrFail();
        $user = User::factory()->create([
            'name' => "Tim {$teamNumber}",
            'email' => "tim{$teamNumber}@indosakti.com",
            'active_role_id' => $teamRole->id,
        ]);
        $user->roles()->attach($teamRole);

        return $user;
    }

    public function test_pic_dashboard_scopes_report_counters_to_own_events(): void
    {
        $this->seedWorkspaceData();
        $pic = User::where('email', 'pic@indosakti.com')->firstOrFail();
        $otherPic = User::factory()->create();

        // A submitted report belonging to another PIC's event.
        $foreignEvent = $this->createEvent($otherPic, 'EVT-DASH-PIC-FOREIGN');
        EventReport::create([
            'event_id' => $foreignEvent->id,
            'sampling_target' => 500,
            'actual_sampling' => 100,
            'status' => ReportStatus::SUBMITTED,
            'submitted_by' => $otherPic->id,
            'submitted_at' => now(),
        ]);

        $expectedPending = EventReport::query()
            ->whereIn('event_id', Event::where('pic_id', $pic->id)->select('id'))
            ->where('status', ReportStatus::SUBMITTED)
            ->count();

        $response = $this->actingAs($pic)->get(route('dashboard'));

        $response->assertOk();
        $stats = $response->inertiaProps('stats');

        $this->assertSame($expectedPending, $stats['pending_reports']);
        $this->assertLessThan(
            EventReport::where('status', ReportStatus::SUBMITTED)->count(),
            $stats['pending_reports'],
        );

        // PIC keeps the operational cross-module counters (§6: MRV waiting, etc.).
        $this->assertArrayHasKey('mrv_pending', $stats);
    }

    public function test_pic_dashboard_uses_all_fjp_for_event_counters_and_trend(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-06-01 12:00:00');

        $picRole = Role::where('slug', 'pic')->firstOrFail();
        $pic = User::factory()->create(['active_role_id' => $picRole->id]);
        $pic->roles()->attach($picRole);
        $otherCreator = User::factory()->create();

        $fjpRows = [
            [
                'status' => Fjp::STATUS_PLAN,
                'event_date' => '2026-06-02',
            ],
            [
                'status' => Fjp::STATUS_CONFIRM,
                'event_date' => '2026-06-02',
                'pic_team_leader_name' => 'Ketua Tim',
                'pic_spg_name' => 'SPG',
            ],
            [
                'status' => Fjp::STATUS_CONFIRM,
                'event_date' => '2026-06-03',
            ],
            [
                'status' => Fjp::STATUS_DONE,
                'event_date' => '2026-06-01',
            ],
            [
                'status' => Fjp::STATUS_CANCEL,
                'event_date' => '2026-06-04',
            ],
            [
                'status' => Fjp::STATUS_CONFIRM,
                'event_date' => '2026-06-04',
                'is_non_regular' => true,
                'created_by' => $otherCreator->id,
            ],
        ];

        foreach ($fjpRows as $index => $attributes) {
            Fjp::create(array_merge([
                'fjp_number' => 'FJP-DASHBOARD-PIC-'.($index + 1),
                'event_name' => 'FJP Dashboard PIC '.($index + 1),
            ], $attributes));
        }

        $event = $this->createEvent($pic, 'EVT-DASH-PIC-FJP-DECOY');
        EventReport::create([
            'event_id' => $event->id,
            'sampling_target' => 500,
            'actual_sampling' => 100,
            'status' => ReportStatus::SUBMITTED,
            'submitted_by' => $pic->id,
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($pic)->get(route('dashboard'));

        $response->assertOk();
        $stats = $response->inertiaProps('stats');

        $this->assertSame(6, $stats['total_events']);
        $this->assertSame(3, $stats['active_events']);
        $this->assertSame(4, $stats['upcoming_events']);
        $this->assertSame(1, $stats['completed_events']);
        $this->assertSame(1, $stats['fjp_plan']);
        $this->assertSame(1, $stats['fjp_team_pending']);
        $this->assertSame(1, $stats['pending_reports']);

        $juneTrend = collect($response->inertiaProps('trend'))->firstWhere('month', 'Jun 26');

        $this->assertNotNull($juneTrend);
        $this->assertSame(5, $juneTrend['total']);
        $this->assertSame(1, $juneTrend['completed']);
    }

    public function test_school_comparison_is_visible_to_roles_with_fjp_view_permission(): void
    {
        $this->seedWorkspaceData();

        $adminEvent = User::where('email', 'admin.event@indosakti.com')->firstOrFail();
        $adminEventResponse = $this->actingAs($adminEvent)->get(route('dashboard'));
        $adminEventResponse->assertOk();
        $this->assertNotSame([], $adminEventResponse->inertiaProps('schoolComparison'));

        // Stop the acting-as session before switching users.
        $this->app['auth']->forgetGuards();

        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $permitterResponse = $this->actingAs($permitter)->get(route('dashboard'));
        $permitterResponse->assertOk();
        $this->assertNotSame([], $permitterResponse->inertiaProps('schoolComparison'));
    }

    public function test_quarterly_actual_uses_done_fjp_student_counts_instead_of_warehouse_issues(): void
    {
        $this->seedWorkspaceData();
        $brand = Brand::create([
            'name' => 'Brand Uji Dashboard '.uniqid(),
            'slug' => 'brand-uji-dashboard-'.uniqid(),
            'quarterly_target_cups' => 1000,
            'is_active' => true,
        ]);
        QuarterlyTarget::create([
            'brand_id' => $brand->id,
            'year' => now()->year,
            'quarter' => (int) ceil(now()->month / 3),
            'start_month' => ((int) ceil(now()->month / 3) - 1) * 3 + 1,
            'target_cups' => 1000,
            'target_shifts' => 34,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-DONE',
            'event_name' => 'FJP dashboard done',
            'brand_id' => $brand->id,
            'event_date' => now()->toDateString(),
            'status' => Fjp::STATUS_DONE,
            'jumlah_siswa_dapodik' => 150,
            'jumlah_siswa_sekolah' => 999,
            'team_group_id' => '00000000-0000-4000-8000-000000000001',
            'team_group_label' => 'Tim 1',
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-DASHBOARD-CONFIRM',
            'event_name' => 'FJP dashboard not done',
            'brand_id' => $brand->id,
            'event_date' => now()->toDateString(),
            'status' => Fjp::STATUS_CONFIRM,
            'jumlah_siswa_dapodik' => 500,
            'jumlah_siswa_sekolah' => 500,
        ]);

        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $row = collect($response->inertiaProps('quarterly'))
            ->firstWhere('brand', $brand->name);

        $this->assertNotNull($row, 'The test brand must appear in the quarterly summary.');
        $this->assertSame(999, $row['actual'], 'Only manually entered student counts from done FJPs may count as cups.');
        $this->assertSame(1000, $row['target']);
        $this->assertSame(1, $row['actual_shifts']);
        $this->assertSame(34, $row['target_shifts']);
        $this->assertSame(2.9, $row['shift_percentage']);
    }

    private function seedWorkspaceData(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    private function createEvent(User $pic, string $eventCode): Event
    {
        return Event::create([
            'event_code' => $eventCode,
            'event_name' => 'Event Uji Dashboard',
            'status' => EventStatus::READY,
            'pic_id' => $pic->id,
            'jug_required' => false,
        ]);
    }
}
