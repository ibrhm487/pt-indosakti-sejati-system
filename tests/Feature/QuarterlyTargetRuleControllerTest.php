<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Fjp;
use App\Models\QuarterlyTarget;
use App\Models\QuarterlyTargetRule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QuarterlyTargetRuleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_a_manual_quarter_rule(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        $payload = [
            'brand_id' => $brand->id,
            'year' => 2026,
            'name' => 'Kuartal Musim Panas',
            'start_date' => '2026-03-01',
            'end_date' => '2026-05-31',
            'target_shifts' => 18,
            'target_cups' => 4200,
        ];

        $this->actingAs($admin)
            ->from(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->post(route('admin.quarterly-target-rules.store'), $payload)
            ->assertRedirect(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->assertSessionHas('success', 'Aturan kuartal berhasil ditambahkan.');

        $rule = QuarterlyTargetRule::query()->firstOrFail();
        $this->assertDatabaseHas('quarterly_target_rules', [
            'id' => $rule->id,
            'brand_id' => $brand->id,
            'year' => 2026,
            'name' => 'Kuartal Musim Panas',
            'start_date' => '2026-03-01',
            'end_date' => '2026-05-31',
            'target_shifts' => 18,
            'target_cups' => 4200,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->put(route('admin.quarterly-target-rules.update', $rule), [
                'name' => 'Kuartal Revisi',
                'start_date' => '2026-04-01',
                'end_date' => '2026-06-30',
                'target_shifts' => 20,
                'target_cups' => 5000,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Aturan kuartal berhasil diperbarui.');

        $this->assertDatabaseHas('quarterly_target_rules', [
            'id' => $rule->id,
            'name' => 'Kuartal Revisi',
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'target_shifts' => 20,
            'target_cups' => 5000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.quarterly-target-rules.destroy', $rule))
            ->assertRedirect();

        $this->assertDatabaseMissing('quarterly_target_rules', ['id' => $rule->id]);
    }

    public function test_permitter_can_create_a_manual_rule_and_see_it_on_the_editor(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($permitter)
            ->from(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->post(route('fjp.quarterly-target-rules.store'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'name' => 'Periode Khusus',
                'start_date' => '2026-02-10',
                'end_date' => '2026-04-20',
                'target_shifts' => 12,
                'target_cups' => 3200,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($permitter)
            ->get(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brandId', $brand->id)
                ->where('year', 2026)
                ->has('rules', 1)
                ->where('rules.0.name', 'Periode Khusus')
                ->where('rules.0.start_date', '2026-02-10')
                ->where('rules.0.end_date', '2026-04-20')
                ->where('rules.0.target_shifts', 12)
                ->where('rules.0.target_cups', 3200));

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', [
                'year' => 2026,
                'brand' => $brand->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brandId', $brand->id)
                ->where('filters.year', 2026)
                ->where('filters.brand', $brand->id)
                ->missing('filters.quarter')
                ->missing('quarters')
                ->has('periods', 1)
                ->where('periods.0.name', 'Periode Khusus')
                ->where('periods.0.start_date', '2026-02-10')
                ->where('periods.0.end_date', '2026-04-20')
                ->where('periods.0.target_shifts', 12)
                ->where('periods.0.target_cups', 3200)
                ->where('periods.0.is_manual_rule', true));
    }

    public function test_manual_rule_periods_cannot_overlap_for_the_same_brand_and_year(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        QuarterlyTargetRule::query()->create([
            'brand_id' => $brand->id,
            'year' => 2026,
            'name' => 'Periode 1',
            'start_date' => '2026-03-01',
            'end_date' => '2026-05-31',
            'target_shifts' => 10,
            'target_cups' => 1000,
        ]);

        $this->actingAs($permitter)
            ->from(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->post(route('fjp.quarterly-target-rules.store'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'name' => 'Periode Bentrok',
                'start_date' => '2026-05-31',
                'end_date' => '2026-07-01',
                'target_shifts' => 10,
                'target_cups' => 1000,
            ])
            ->assertSessionHasErrors([
                'start_date' => 'Periode aturan tidak boleh bertumpang tindih dengan aturan lain pada brand dan tahun yang sama.',
            ]);

        $this->assertDatabaseCount('quarterly_target_rules', 1);
    }

    public function test_manual_rule_dates_must_be_ordered_and_within_the_selected_year(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        $payload = [
            'brand_id' => $brand->id,
            'year' => 2026,
            'name' => 'Periode Invalid',
            'start_date' => '2026-08-01',
            'end_date' => '2026-07-31',
            'target_shifts' => 10,
            'target_cups' => 1000,
        ];

        $this->actingAs($admin)
            ->from(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->post(route('admin.quarterly-target-rules.store'), $payload)
            ->assertSessionHasErrors([
                'end_date' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            ]);

        $payload['start_date'] = '2027-01-01';
        $payload['end_date'] = '2027-02-01';

        $this->actingAs($admin)
            ->from(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->post(route('admin.quarterly-target-rules.store'), $payload)
            ->assertSessionHasErrors([
                'start_date' => 'Tanggal mulai harus berada pada tahun aturan.',
                'end_date' => 'Tanggal akhir harus berada pada tahun aturan.',
            ]);

        $this->assertDatabaseCount('quarterly_target_rules', 0);
    }

    public function test_manual_rule_rejects_negative_shift_or_cup_targets(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($permitter)
            ->from(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->post(route('fjp.quarterly-target-rules.store'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'name' => 'Periode Invalid',
                'start_date' => '2026-01-01',
                'end_date' => '2026-03-31',
                'target_shifts' => -1,
                'target_cups' => -10,
            ])
            ->assertSessionHasErrors(['target_shifts', 'target_cups']);

        $this->assertDatabaseCount('quarterly_target_rules', 0);
    }

    public function test_manual_quarter_rules_apply_to_dashboard_fjp_totals_by_event_date(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-03-20');
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        QuarterlyTargetRule::query()->create([
            'brand_id' => $brand->id,
            'year' => 2026,
            'name' => 'Periode Maret',
            'start_date' => '2026-03-10',
            'end_date' => '2026-03-25',
            'target_shifts' => 5,
            'target_cups' => 500,
        ]);
        $this->createFjp($brand, 'FJP-RULE-START', '2026-03-10', 100, 75, 1);
        $this->createFjp($brand, 'FJP-RULE-END', '2026-03-25', 50, 125, 2);
        $this->createFjp($brand, 'FJP-RULE-OUTSIDE', '2026-03-26', 999, 300, 3);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $row = collect($response->inertiaProps('quarterly'))
            ->firstWhere('brand', $brand->name);

        $this->assertSame('Periode Maret', $row['period_label']);
        $this->assertSame('2026-03-10', $row['period_start_date']);
        $this->assertSame('2026-03-25', $row['period_end_date']);
        $this->assertSame(200, $row['actual']);
        $this->assertSame(2, $row['actual_shifts']);
        $this->assertSame(500, $row['target']);
        $this->assertSame(5, $row['target_shifts']);
    }

    public function test_legacy_quarter_totals_use_manual_student_counts_and_completed_team_numbers(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-03-20');
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        QuarterlyTarget::query()->create([
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 1,
            'start_month' => 1,
            'target_cups' => 5000,
            'target_shifts' => 20,
        ]);
        $teamGroupId = (string) Str::uuid();
        $this->createFjp($brand, 'FJP-TEAM-3-SCHOOL-1', '2026-03-10', 50, 100, 3, $teamGroupId);
        $this->createFjp($brand, 'FJP-TEAM-3-SCHOOL-2', '2026-03-10', 60, 200, 3, $teamGroupId);
        $this->createFjp($brand, 'FJP-TEAM-2', '2026-03-11', 70, 300, 2);
        $this->createFjp($brand, 'FJP-TEAM-5-NOT-DONE', '2026-03-12', 80, 400, 5, null, Fjp::STATUS_CONFIRM);

        $response = $this->actingAs($admin)->get(route('quarterly-targets.index', [
            'year' => 2026,
            'brand' => $brand->id,
        ]));

        $response->assertOk();
        $period = collect($response->inertiaProps('periods'))->firstWhere('name', 'Q1');
        $this->assertSame(600, $period['actual_cups']);
        $this->assertSame(2, $period['actual_shifts']);
    }

    public function test_done_fjp_reduces_the_target_for_its_selected_brand_by_team_group(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-19');
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = Brand::create([
            'name' => 'MILO Simulation',
            'slug' => 'milo-simulation',
            'quarterly_target_cups' => 300000,
            'is_active' => true,
        ]);
        QuarterlyTargetRule::query()->create([
            'brand_id' => $brand->id,
            'year' => 2026,
            'name' => 'MILO Q4',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
            'target_shifts' => 300,
            'target_cups' => 300000,
        ]);

        $teamOneGroupId = (string) Str::uuid();
        $teamTwoGroupId = (string) Str::uuid();
        foreach ([
            ['FJP-NOV26-001', 570, 600, $teamOneGroupId, 'Tim 1'],
            ['FJP-NOV26-002', 484, 500, $teamOneGroupId, 'Tim 1'],
            ['FJP-NOV26-003', 319, 400, $teamTwoGroupId, 'Tim 2'],
            ['FJP-NOV26-004', 250, 300, $teamTwoGroupId, 'Tim 2'],
        ] as [$number, $dapodikStudents, $schoolStudents, $teamGroupId, $teamGroupLabel]) {
            Fjp::create([
                'fjp_number' => $number,
                'event_name' => $number,
                'brand_id' => $brand->id,
                'event_date' => '2026-11-26',
                'status' => Fjp::STATUS_DONE,
                'jumlah_siswa_dapodik' => $dapodikStudents,
                'jumlah_siswa_sekolah' => $schoolStudents,
                'team_group_id' => $teamGroupId,
                'team_group_label' => $teamGroupLabel,
            ]);
        }

        Fjp::create([
            'fjp_number' => 'FJP-NOV26-SUBMITTED',
            'event_name' => 'FJP November submitted',
            'brand_id' => $brand->id,
            'event_date' => '2026-11-26',
            'status' => Fjp::STATUS_CONFIRM,
            'jumlah_siswa_dapodik' => 370,
            'jumlah_siswa_sekolah' => 370,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $row = collect($response->inertiaProps('quarterly'))
            ->firstWhere('brand', $brand->name);

        $this->assertSame('MILO Q4', $row['period_label']);
        $this->assertSame(2, $row['actual_shifts']);
        $this->assertSame(1800, $row['actual']);
        $this->assertSame(300, $row['target_shifts']);
        $this->assertSame(300000, $row['target']);
    }

    public function test_unassigned_done_fjp_reduces_targets_when_one_brand_period_matches(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-19');
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        QuarterlyTargetRule::query()->create([
            'brand_id' => $brand->id,
            'year' => 2026,
            'name' => 'November',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
            'target_shifts' => 10,
            'target_cups' => 1000,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-UNASSIGNED-UNIQUE-PERIOD',
            'event_name' => 'FJP without a brand',
            'event_date' => '2026-11-26',
            'status' => Fjp::STATUS_DONE,
            'jumlah_siswa_sekolah' => 333,
            'team_group_id' => (string) Str::uuid(),
            'team_group_label' => 'Tim 1',
        ]);

        $dashboard = $this->actingAs($admin)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboardRow = collect($dashboard->inertiaProps('quarterly'))
            ->firstWhere('brand', $brand->name);

        $this->assertNotNull($dashboardRow);
        $this->assertSame(333, $dashboardRow['actual']);
        $this->assertSame(1, $dashboardRow['actual_shifts']);

        $this->actingAs($admin)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.0.actual_cups', 333)
                ->where('periods.0.actual_shifts', 1));

        $this->withoutVite();
        $this->actingAs($admin)
            ->get(route('brands.show', $brand))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('quarterly.cups', 333)
                ->where('quarterly.shifts', 1));
    }

    public function test_done_fjp_without_brand_is_not_assigned_to_any_brand_target(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-19');
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brands = collect([
            ['name' => 'Brand One', 'slug' => 'brand-one'],
            ['name' => 'Brand Two', 'slug' => 'brand-two'],
        ])->map(fn (array $data): Brand => Brand::create([
            ...$data,
            'quarterly_target_cups' => 1000,
            'is_active' => true,
        ]));

        foreach ($brands as $brand) {
            QuarterlyTargetRule::query()->create([
                'brand_id' => $brand->id,
                'year' => 2026,
                'name' => 'November',
                'start_date' => '2026-11-01',
                'end_date' => '2026-12-31',
                'target_shifts' => 10,
                'target_cups' => 1000,
            ]);
        }

        Fjp::create([
            'fjp_number' => 'FJP-NOV26-AMBIGUOUS',
            'event_name' => 'FJP November ambiguous brand',
            'event_date' => '2026-11-26',
            'status' => Fjp::STATUS_DONE,
            'jumlah_siswa_sekolah' => 250,
            'team_group_id' => (string) Str::uuid(),
            'team_group_label' => 'Tim 1',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $rows = collect($response->inertiaProps('quarterly'))
            ->whereIn('brand', $brands->pluck('name'));

        $this->assertCount(2, $rows);
        $this->assertSame([0, 0], $rows->pluck('actual_shifts')->values()->all());
        $this->assertSame([0, 0], $rows->pluck('actual')->values()->all());

        $this->withoutVite();
        foreach ($brands as $brand) {
            $this->actingAs($admin)
                ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('periods.0.actual_cups', 0)
                    ->where('periods.0.actual_shifts', 0));

            $this->actingAs($admin)
                ->get(route('brands.show', $brand))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('quarterly.cups', 0)
                    ->where('quarterly.shifts', 0));
        }
    }

    public function test_quarter_target_filters_keep_each_fjp_under_its_own_brand(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-19');
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $milo = Brand::create([
            'name' => 'MILO',
            'slug' => 'milo-quarter-filter',
            'quarterly_target_cups' => 1000,
            'is_active' => true,
        ]);
        $dancow = Brand::create([
            'name' => 'Dancow',
            'slug' => 'dancow-quarter-filter',
            'quarterly_target_cups' => 2000,
            'is_active' => true,
        ]);

        foreach ([
            [$milo, 'MILO Q4', 1000],
            [$dancow, 'Dancow Q4', 2000],
        ] as [$brand, $name, $targetCups]) {
            QuarterlyTargetRule::query()->create([
                'brand_id' => $brand->id,
                'year' => 2026,
                'name' => $name,
                'start_date' => '2026-11-01',
                'end_date' => '2026-12-31',
                'target_shifts' => 10,
                'target_cups' => $targetCups,
            ]);
        }

        $this->createFjp($milo, 'FJP-MILO-QUARTER', '2026-11-26', 999, 111, 1);
        $this->createFjp($dancow, 'FJP-DANCOW-QUARTER', '2026-11-26', 888, 222, 1);
        Fjp::create([
            'fjp_number' => 'FJP-WITHOUT-BRAND-QUARTER',
            'event_name' => 'FJP without brand',
            'event_date' => '2026-11-26',
            'status' => Fjp::STATUS_DONE,
            'jumlah_siswa_dapodik' => 777,
            'jumlah_siswa_sekolah' => 333,
            'team_group_id' => (string) Str::uuid(),
            'team_group_label' => 'Tim 1',
        ]);

        $miloResponse = $this->actingAs($admin)->get(route('quarterly-targets.index', [
            'year' => 2026,
            'brand' => $milo->id,
        ]));
        $miloResponse->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brandId', $milo->id)
                ->where('periods.0.name', 'MILO Q4')
                ->where('periods.0.actual_cups', 111)
                ->where('periods.0.actual_shifts', 1));

        $dancowResponse = $this->actingAs($admin)->get(route('quarterly-targets.index', [
            'year' => 2026,
            'brand' => $dancow->id,
        ]));
        $dancowResponse->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brandId', $dancow->id)
                ->where('periods.0.name', 'Dancow Q4')
                ->where('periods.0.actual_cups', 222)
                ->where('periods.0.actual_shifts', 1));
    }

    public function test_pic_cannot_manage_manual_quarter_rules(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $pic = User::where('email', 'pic@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($pic)
            ->post(route('fjp.quarterly-target-rules.store'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'name' => 'Periode PIC',
                'start_date' => '2026-01-01',
                'end_date' => '2026-03-31',
                'target_shifts' => 1,
                'target_cups' => 100,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('quarterly_target_rules', 0);
    }

    private function createBrand(): Brand
    {
        return Brand::create([
            'name' => 'Test Brand',
            'slug' => 'test-brand',
            'quarterly_target_cups' => 1000,
            'is_active' => true,
        ]);
    }

    private function createFjp(
        Brand $brand,
        string $number,
        string $date,
        int $dapodikStudents,
        int $manualStudents,
        int $teamNumber,
        ?string $teamGroupId = null,
        string $status = Fjp::STATUS_DONE,
    ): Fjp {
        return Fjp::create([
            'fjp_number' => $number,
            'event_name' => $number,
            'brand_id' => $brand->id,
            'event_date' => $date,
            'status' => $status,
            'jumlah_siswa_dapodik' => $dapodikStudents,
            'jumlah_siswa_sekolah' => $manualStudents,
            'team_group_id' => $teamGroupId ?? (string) Str::uuid(),
            'team_group_label' => "Tim {$teamNumber}",
        ]);
    }
}
