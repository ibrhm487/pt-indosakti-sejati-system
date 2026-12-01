<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Fjp;
use App\Models\QuarterlyTarget;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QuarterlyTargetControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_permitter_can_update_a_brand_target_for_one_quarter(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $response = $this->actingAs($permitter)
            ->from(route('quarterly-targets.index', ['year' => 2026]))
            ->put(route('quarterly-targets.update', $brand), [
                'year' => 2026,
                'quarter' => 2,
                'target_cups' => 8500,
                'target_shifts' => 34,
            ]);

        $response->assertRedirect(route('quarterly-targets.index', ['year' => 2026]));
        $this->assertDatabaseHas('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 2,
            'start_month' => 4,
            'target_cups' => 8500,
            'target_shifts' => 34,
        ]);

        $this->actingAs($permitter)
            ->from(route('quarterly-targets.index', ['year' => 2026]))
            ->put(route('quarterly-targets.update', $brand), [
                'year' => 2026,
                'quarter' => 2,
                'target_cups' => 9000,
            ])
            ->assertRedirect();

        $this->assertSame(
            1,
            QuarterlyTarget::query()
                ->where('brand_id', $brand->id)
                ->where('year', 2026)
                ->where('quarter', 2)
                ->count(),
        );
        $this->assertDatabaseHas('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 2,
            'target_cups' => 9000,
            'target_shifts' => 34,
        ]);
    }

    public function test_operational_page_shows_active_brands_with_configured_target_and_actuals(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        $this->createFjp($brand, 'FJP-QUARTER-DONE-001', '2026-04-10', 'done', 175, null, 1);
        $this->createFjp($brand, 'FJP-QUARTER-DONE-002', '2026-06-20', 'done', null, 85, 2);
        $this->createFjp($brand, 'FJP-QUARTER-NOT-DONE', '2026-06-25', 'confirm', 999, 999, 1);

        $response = $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Targets/Quarterly')
                ->where('filters.year', 2026)
                ->where('filters.brand', $brand->id)
                ->missing('filters.quarter')
                ->missing('quarters')
                ->has('brands', 1)
                ->where('brandId', $brand->id)
                ->has('periods', 4)
                ->where('periods.1.name', 'Q2')
                ->where('periods.1.target_cups', 1000)
                ->where('periods.1.actual_cups', 85)
                ->where('periods.1.remaining_cups', 915)
                ->where('periods.1.target_shifts', 0)
                ->where('periods.1.actual_shifts', 2)
                ->where('periods.1.remaining_shifts', 0)
                ->where('periods.1.shift_percentage', 0)
                ->where('periods.1.percentage', fn ($p) => $p == 8.5)
                ->where('periods.1.is_configured', false)
            );

        $this->actingAs($permitter)
            ->put(route('quarterly-targets.update', $brand), [
                'year' => 2026,
                'quarter' => 2,
                'target_cups' => 1300,
                'target_shifts' => 34,
            ]);

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.1.target_cups', 1300)
                ->where('periods.1.percentage', fn ($p) => $p == 6.5)
                ->where('periods.1.target_shifts', 34)
                ->where('periods.1.actual_shifts', 2)
                ->where('periods.1.shift_percentage', fn ($p) => $p == 5.9)
                ->where('periods.1.is_configured', true)
            );
    }

    public function test_completed_fjp_totals_follow_the_permitter_configured_quarter_months(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($permitter)
            ->put(route('fjp.quarterly-targets.update'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'targets' => [
                    ['quarter' => 1, 'start_month' => 1, 'target_cups' => 100, 'target_shifts' => 10],
                    ['quarter' => 2, 'start_month' => 5, 'target_cups' => 200, 'target_shifts' => 20],
                    ['quarter' => 3, 'start_month' => 8, 'target_cups' => 300, 'target_shifts' => 30],
                    ['quarter' => 4, 'start_month' => 11, 'target_cups' => 400, 'target_shifts' => 40],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->createFjp($brand, 'FJP-CUSTOM-Q1', '2026-04-30', 'done', null, 75, 1);
        $this->createFjp($brand, 'FJP-CUSTOM-Q2', '2026-05-01', 'done', 90, 90, 1);
        $this->createFjp($brand, 'FJP-CUSTOM-Q1-DELETED', '2026-04-29', 'done', 200, 200, 1)->delete();

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.0.start_month', 1)
                ->where('periods.0.end_month', 4)
                ->where('periods.0.actual_cups', 75)
                ->where('periods.0.remaining_cups', 25)
                ->where('periods.0.actual_shifts', 1)
                ->where('periods.0.remaining_shifts', 9));

        $this->assertDatabaseHas('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 2,
            'start_month' => 5,
            'target_cups' => 200,
            'target_shifts' => 20,
        ]);
    }

    public function test_deleting_a_completed_fjp_removes_its_cups_from_quarterly_actuals(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        $fjp = $this->createFjp($brand, 'FJP-QUARTER-DELETE-001', '2026-04-10', 'done', null, 125, 1);

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.1.actual_cups', 125)
                ->where('periods.1.remaining_cups', 875));

        $this->actingAs($permitter)
            ->delete(route('fjp.destroy', $fjp))
            ->assertRedirect(route('fjp.index'));

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.1.actual_cups', 0)
                ->where('periods.1.remaining_cups', 1000));
    }

    public function test_quarterly_shifts_count_completed_team_groups_once_and_update_when_the_last_fjp_is_deleted(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();
        QuarterlyTarget::create([
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 2,
            'start_month' => 4,
            'target_cups' => 1000,
            'target_shifts' => 10,
        ]);

        $firstTeamFjp = $this->createFjp($brand, 'FJP-TEAM-A-001', '2026-04-10', 'done', null, 100, 1);
        $secondTeamFjp = $this->createFjp($brand, 'FJP-TEAM-A-002', '2026-04-10', 'done', null, 150, 1);
        // Legacy data can have separate IDs per school even though the
        // displayed team name identifies the same team.
        $secondTeamFjp->update(['team_group_label' => 'Team Alpha']);
        $firstTeamFjp->update(['team_group_label' => 'Team Alpha']);
        $otherTeamFjp = $this->createFjp($brand, 'FJP-TEAM-B-001', '2026-04-10', 'done', null, 200, 2);

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.1.actual_shifts', 2)
                ->where('periods.1.remaining_shifts', 8)
                ->where('periods.1.actual_cups', 450));

        $this->actingAs($permitter)
            ->delete(route('fjp.destroy', $secondTeamFjp))
            ->assertRedirect(route('fjp.index'));

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.1.actual_shifts', 2)
                ->where('periods.1.actual_cups', 300));

        $this->actingAs($permitter)
            ->delete(route('fjp.destroy', $firstTeamFjp))
            ->assertRedirect(route('fjp.index'));

        $this->actingAs($permitter)
            ->get(route('quarterly-targets.index', ['year' => 2026, 'brand' => $brand->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods.1.actual_shifts', 1)
                ->where('periods.1.remaining_shifts', 9)
                ->where('periods.1.actual_cups', 200));

        $this->assertNotNull($otherTeamFjp->fresh());
    }

    public function test_quarter_month_ranges_must_cover_the_calendar_year_without_overlap(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($permitter)
            ->from(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->put(route('fjp.quarterly-targets.update'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'targets' => [
                    ['quarter' => 1, 'start_month' => 1, 'target_cups' => 100, 'target_shifts' => 10],
                    ['quarter' => 2, 'start_month' => 5, 'target_cups' => 200, 'target_shifts' => 20],
                    ['quarter' => 3, 'start_month' => 5, 'target_cups' => 300, 'target_shifts' => 30],
                    ['quarter' => 4, 'start_month' => 11, 'target_cups' => 400, 'target_shifts' => 40],
                ],
            ])
            ->assertRedirect(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->assertSessionHasErrors('targets.2.start_month');

        $this->assertDatabaseMissing('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
        ]);
    }

    public function test_first_quarter_must_start_in_january(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permitter = User::where('email', 'permitter@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($permitter)
            ->from(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->put(route('fjp.quarterly-targets.update'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'targets' => [
                    ['quarter' => 1, 'start_month' => 2, 'target_cups' => 100, 'target_shifts' => 10],
                    ['quarter' => 2, 'start_month' => 5, 'target_cups' => 200, 'target_shifts' => 20],
                    ['quarter' => 3, 'start_month' => 8, 'target_cups' => 300, 'target_shifts' => 30],
                    ['quarter' => 4, 'start_month' => 11, 'target_cups' => 400, 'target_shifts' => 40],
                ],
            ])
            ->assertRedirect(route('fjp.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->assertSessionHasErrors('targets.0.start_month');

        $this->assertDatabaseMissing('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
        ]);
    }

    public function test_admin_page_lists_four_quarters_for_the_selected_brand(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        QuarterlyTarget::create([
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 3,
            'start_month' => 7,
            'target_cups' => 5400,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/QuarterlyTargets/Index')
                ->where('brandId', $brand->id)
                ->where('year', 2026)
                ->has('brands', 1)
                ->has('years', 4)
                ->has('targets', 4)
                ->where('targets.0.quarter', 1)
                ->where('targets.0.start_month', 1)
                ->where('targets.0.target_cups', 0)
                ->where('targets.2.quarter', 3)
                ->where('targets.2.start_month', 7)
                ->where('targets.2.target_cups', 5400)
                ->where('targets.2.target_shifts', 0)
                ->where('targets.3.quarter', 4)
            );
    }

    public function test_admin_can_update_all_quarters_for_a_brand_in_one_request(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $response = $this->actingAs($admin)
            ->from(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->put(route('admin.quarterly-targets.update'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'targets' => [
                    ['quarter' => 1, 'start_month' => 1, 'target_cups' => 100, 'target_shifts' => 1],
                    ['quarter' => 2, 'start_month' => 4, 'target_cups' => 200, 'target_shifts' => 2],
                    ['quarter' => 3, 'start_month' => 7, 'target_cups' => 300, 'target_shifts' => 3],
                    ['quarter' => 4, 'start_month' => 10, 'target_cups' => 400, 'target_shifts' => 4],
                ],
            ]);

        $response->assertSessionHas('success');
        $this->assertSame(4, QuarterlyTarget::query()->where('brand_id', $brand->id)->where('year', 2026)->count());
        $this->assertDatabaseHas('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 2,
            'start_month' => 4,
            'target_cups' => 200,
            'target_shifts' => 2,
        ]);
    }

    public function test_user_without_target_permission_cannot_open_target_editor(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $team = User::where('email', 'team@indosakti.com')->firstOrFail();

        $this->actingAs($team)
            ->get(route('quarterly-targets.index'))
            ->assertForbidden();
    }

    public function test_pic_cannot_view_permitter_quarter_configuration(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $pic = User::where('email', 'pic@indosakti.com')->firstOrFail();

        $this->actingAs($pic)
            ->get(route('fjp.quarterly-targets.index'))
            ->assertForbidden();
    }

    public function test_pic_cannot_change_permitter_quarter_configuration(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $pic = User::where('email', 'pic@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($pic)
            ->put(route('fjp.quarterly-targets.update'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'targets' => [
                    ['quarter' => 1, 'start_month' => 1, 'target_cups' => 100, 'target_shifts' => 10],
                    ['quarter' => 2, 'start_month' => 4, 'target_cups' => 200, 'target_shifts' => 20],
                    ['quarter' => 3, 'start_month' => 7, 'target_cups' => 300, 'target_shifts' => 30],
                    ['quarter' => 4, 'start_month' => 10, 'target_cups' => 400, 'target_shifts' => 40],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
        ]);
    }

    public function test_target_update_rejects_a_negative_target_without_persisting_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::where('email', 'admin@indosakti.com')->firstOrFail();
        $brand = $this->createBrand();

        $this->actingAs($admin)
            ->from(route('admin.quarterly-targets.index', ['brand' => $brand->id, 'year' => 2026]))
            ->put(route('admin.quarterly-targets.update'), [
                'brand_id' => $brand->id,
                'year' => 2026,
                'targets' => [
                    ['quarter' => 1, 'start_month' => 1, 'target_cups' => 100, 'target_shifts' => -1],
                ],
            ])
            ->assertSessionHasErrors('targets.0.target_shifts');

        $this->assertDatabaseMissing('quarterly_targets', [
            'brand_id' => $brand->id,
            'year' => 2026,
            'quarter' => 1,
        ]);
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
        string $status,
        ?int $dapodikStudents,
        ?int $schoolStudents,
        int $teamNumber,
    ): Fjp {
        return Fjp::create([
            'fjp_number' => $number,
            'event_name' => $number,
            'brand_id' => $brand->id,
            'event_date' => $date,
            'status' => $status,
            'jumlah_siswa_dapodik' => $dapodikStudents,
            'jumlah_siswa_sekolah' => $schoolStudents,
            'team_group_id' => (string) Str::uuid(),
            'team_group_label' => "Tim {$teamNumber}",
        ]);
    }
}
