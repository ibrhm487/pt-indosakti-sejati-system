<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Fjp;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WarehouseUpcomingVenueTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_sees_confirmed_regular_and_non_regular_venues_for_tomorrow(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-23 12:00:00');

        $regularVenue = Venue::create([
            'name' => 'Sekolah Reguler Besok',
            'address' => 'Jalan Reguler',
            'city' => 'Jakarta Selatan',
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-WH-REGULAR-TOMORROW',
            'event_name' => 'Sampling sekolah reguler',
            'school_name' => $regularVenue->name,
            'venue_id' => $regularVenue->id,
            'event_date' => '2026-11-24',
            'start_time' => '08:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-WH-NONREG-TOMORROW',
            'event_name' => 'Toko Non Reguler Besok',
            'address' => 'Jalan Non Reguler',
            'city' => 'Jakarta Barat',
            'event_date' => '2026-11-24',
            'start_time' => '10:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => true,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-WH-PLAN-TOMORROW',
            'event_name' => 'Belum Confirm',
            'event_date' => '2026-11-24',
            'status' => Fjp::STATUS_PLAN,
            'is_non_regular' => false,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-WH-REGULAR-OTHER-DATE',
            'event_name' => 'Tanggal Lain',
            'event_date' => '2026-11-25',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
        ]);

        $response = $this->actingAs($this->user('warehouse@indosakti.com'))
            ->get(route('warehouse.venues.upcoming'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Warehouse/UpcomingVenues/Index')
                ->where('filters.event_date', '2026-11-24')
                ->has('venues.data', 2));
        $rows = collect($response->inertiaProps('venues.data'));
        $regularVenue = $rows->first(
            fn (array $row): bool => collect($row['venues'])->contains(
                'fjp_number',
                'FJP-WH-REGULAR-TOMORROW',
            ),
        );
        $nonRegularVenue = $rows->first(
            fn (array $row): bool => collect($row['venues'])->contains(
                'fjp_number',
                'FJP-WH-NONREG-TOMORROW',
            ),
        );

        $this->assertSame(
            'Sekolah Reguler Besok',
            collect($regularVenue['venues'])->firstWhere('fjp_number', 'FJP-WH-REGULAR-TOMORROW')['venue_name'],
        );
        $this->assertSame('Reguler', $regularVenue['type']);
        $this->assertSame(
            'Toko Non Reguler Besok',
            collect($nonRegularVenue['venues'])->firstWhere('fjp_number', 'FJP-WH-NONREG-TOMORROW')['venue_name'],
        );
        $this->assertSame('Non-reguler', $nonRegularVenue['type']);
        $this->assertSame('2026-11-24', $regularVenue['event_date']);
    }

    public function test_warehouse_sees_schools_from_one_confirmed_team_as_a_single_venue_group(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-23 12:00:00');

        $teamGroupId = 'rawamangun-team-group';
        $firstSchool = Fjp::create([
            'fjp_number' => 'FJP-WH-RAWAMANGUN-05',
            'event_name' => 'SDN RAWAMANGUN 05',
            'school_name' => 'SDN RAWAMANGUN 05',
            'event_date' => '2026-11-24',
            'start_time' => '07:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => $teamGroupId,
            'team_group_label' => 'Tim 1',
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-WH-RAWAMANGUN-02',
            'event_name' => 'SDN RAWAMANGUN 02',
            'school_name' => 'SDN RAWAMANGUN 02',
            'event_date' => '2026-11-24',
            'start_time' => '09:00:00',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => $teamGroupId,
            'team_group_label' => 'Tim 1',
        ]);

        $response = $this->actingAs($this->user('warehouse@indosakti.com'))
            ->get(route('warehouse.venues.upcoming'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Warehouse/UpcomingVenues/Index')
                ->has('venues.data', 1)
                ->where('venues.data.0.id', $firstSchool->id)
                ->where('venues.data.0.team_group_label', 'Tim 1')
                ->has('venues.data.0.venues', 2));
        $groupedVenue = $response->inertiaProps('venues.data.0.venues');

        $this->assertSame(
            ['SDN RAWAMANGUN 05', 'SDN RAWAMANGUN 02'],
            collect($groupedVenue)->pluck('venue_name')->all(),
        );
    }

    public function test_warehouse_mrv_form_lists_confirmed_schools_from_the_same_team(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-23 12:00:00');

        $teamGroupId = 'mrv-event-team-group';
        $regularFjp = Fjp::create([
            'fjp_number' => 'FJP-WH-MRV-REGULAR',
            'event_name' => 'Sekolah FJP MRV',
            'school_name' => 'SD MRV',
            'event_date' => '2026-11-24',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => 'mrv-planned-group-one',
            'team_group_label' => 'Tim Rencana 1',
        ]);
        $secondSchoolFjp = Fjp::create([
            'fjp_number' => 'FJP-WH-MRV-SECOND',
            'event_name' => 'Sekolah Kedua FJP MRV',
            'school_name' => 'SD MRV Kedua',
            'event_date' => '2026-11-24',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => 'mrv-planned-group-two',
            'team_group_label' => 'Tim Rencana 2',
        ]);
        $warehouse = $this->user('warehouse@indosakti.com');
        foreach ([$regularFjp, $secondSchoolFjp] as $index => $fjp) {
            Event::create([
                'event_code' => 'EVT-WH-MRV-TEAM-'.$index,
                'event_name' => $fjp->event_name,
                'fjp_id' => $fjp->id,
                'event_date' => '2026-11-24',
                'status' => EventStatus::PLANNING,
                'pic_id' => $warehouse->id,
                'team_group_id' => $teamGroupId,
            ]);
        }
        Fjp::create([
            'fjp_number' => 'FJP-WH-MRV-PLAN',
            'event_name' => 'Belum Confirm MRV',
            'event_date' => '2026-11-24',
            'status' => Fjp::STATUS_PLAN,
            'is_non_regular' => false,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-WH-MRV-PAST',
            'event_name' => 'FJP Lampau MRV',
            'event_date' => '2026-11-22',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
        ]);

        $response = $this->actingAs($warehouse)
            ->get(route('warehouse.mrv.create', ['fjp_venue' => $regularFjp->id]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Warehouse/Mrv/Form')
                ->where('initialVenueFjpId', $regularFjp->id)
                ->where('initialVenueNames.0', 'SD MRV')
                ->where('initialVenueNames.1', 'SD MRV Kedua')
                ->where('initialVenueFjpIds.0', $regularFjp->id)
                ->where('initialVenueFjpIds.1', $secondSchoolFjp->id)
                ->has('scheduledFjpVenues', 2)
                ->where('scheduledFjpVenues.0.team_group_id', '2026-11-24|group:'.$teamGroupId)
                ->where('scheduledFjpVenues.1.team_group_id', '2026-11-24|group:'.$teamGroupId));
        $venues = collect($response->inertiaProps('scheduledFjpVenues'))->keyBy('fjp_number');

        $this->assertSame('SD MRV', $venues['FJP-WH-MRV-REGULAR']['venue_name']);
        $this->assertSame('Reguler', $venues['FJP-WH-MRV-REGULAR']['type']);
        $this->assertSame('SD MRV Kedua', $venues['FJP-WH-MRV-SECOND']['venue_name']);
        $this->assertSame('Reguler', $venues['FJP-WH-MRV-SECOND']['type']);
    }

    public function test_warehouse_mrv_form_prefills_a_single_confirmed_school_into_venue_names(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo('2026-11-24 08:00:00');

        $fjp = Fjp::create([
            'fjp_number' => 'FJP-WH-MRV-SINGLE-SCHOOL',
            'event_name' => 'SDN Sekolah Tunggal',
            'school_name' => 'SDN Sekolah Tunggal',
            'event_date' => '2026-11-24',
            'status' => Fjp::STATUS_CONFIRM,
            'is_non_regular' => false,
            'team_group_id' => 'mrv-single-school-group',
            'team_group_label' => 'Tim 2',
        ]);

        $response = $this->actingAs($this->user('warehouse@indosakti.com'))
            ->get(route('warehouse.mrv.create', ['fjp_venue' => $fjp->id]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Warehouse/Mrv/Form')
                ->where('initialVenueFjpId', $fjp->id)
                ->where('initialVenueNames.0', 'SDN Sekolah Tunggal')
                ->where('initialVenueFjpIds.0', $fjp->id)
                ->has('initialVenueNames', 1)
                ->has('initialVenueFjpIds', 1));
    }

    public function test_users_without_warehouse_access_cannot_view_upcoming_venues(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('warehouse.venues.upcoming'));

        $response->assertForbidden();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
