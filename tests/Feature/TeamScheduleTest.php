<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Brand;
use App\Models\Event;
use App\Models\EventTeamMember;
use App\Models\Personnel;
use App\Models\TeamSchedule;
use App\Models\TeamScheduleMember;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    public function test_permitter_creates_a_standalone_team_schedule(): void
    {
        $permitter = $this->user('permitter@indosakti.com');
        $brand = Brand::query()->firstOrFail();

        $this->actingAs($permitter)
            ->post(route('team-schedules.store'), [
                'event_name' => 'Event Komunitas Mandiri',
                'brand_id' => $brand->id,
                'event_date' => today()->addDays(30)->toDateString(),
                'start_time' => '09:00',
                'end_time' => '12:00',
                'venue' => 'Gedung Serbaguna',
                'location' => 'Jakarta Selatan',
                'team_number' => 2,
                'pic_id' => $this->user('pic@indosakti.com')->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('team_schedules', [
            'event_name' => 'Event Komunitas Mandiri',
            'brand_id' => $brand->id,
            'team_number' => 2,
            'created_by' => $permitter->id,
        ]);
        $this->assertDatabaseMissing('events', [
            'event_name' => 'Event Komunitas Mandiri',
        ]);

        $schedule = TeamSchedule::query()
            ->where('event_name', 'Event Komunitas Mandiri')
            ->firstOrFail();
        $schedule->update(['remark' => 'Catatan internal PIC']);

        $this->actingAs($permitter)
            ->get(route('team-schedules.index', ['search' => 'Event Komunitas Mandiri']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TeamSchedules/Index')
                ->where('rows.data.0.team_label', 'Tim 2')
                ->where('rows.data.0.event_name', 'Event Komunitas Mandiri')
                ->where('rows.data.0.remark', null)
                ->where('rows.data.0.team_members', [])
                ->where('canManage', true)
                ->where('canAssignMembers', false));
    }

    public function test_pic_assigns_a_team_leader_and_spg_and_updates_the_remark(): void
    {
        $pic = $this->user('pic@indosakti.com');
        $schedule = $this->schedule();
        $teamLeader = Personnel::query()->where('name', 'Team Leader 1')->firstOrFail();
        $spg = Personnel::query()->where('name', 'SPG 1')->firstOrFail();

        $this->actingAs($pic)
            ->put(route('team-schedules.members.update', $schedule), [
                'team_leader_personnel_id' => $teamLeader->id,
                'spg_personnel_id' => $spg->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($pic)
            ->patch(route('team-schedules.remark', $schedule), [
                'remark' => 'Bawa perlengkapan promosi.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('team_schedule_members', [
            'team_schedule_id' => $schedule->id,
            'personnel_id' => $teamLeader->id,
            'position' => 'Team Leader',
        ]);
        $this->assertDatabaseHas('team_schedule_members', [
            'team_schedule_id' => $schedule->id,
            'personnel_id' => $spg->id,
            'position' => 'SPG',
        ]);
        $this->assertSame('Bawa perlengkapan promosi.', $schedule->fresh()->remark);

        $this->actingAs($pic)
            ->get(route('team-schedules.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('rows.data.0.team_assignment_status', 'Jadwal siap dilaksanakan')
                ->where('rows.data.0.team_members.0.position', 'Team Leader')
                ->where('rows.data.0.remark', 'Bawa perlengkapan promosi.'));

        $spgAssignment = TeamScheduleMember::query()
            ->where('team_schedule_id', $schedule->id)
            ->where('position', 'SPG')
            ->firstOrFail();

        $this->actingAs($pic)
            ->delete(route('team-schedules.members.destroy', [$schedule, $spgAssignment]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($spgAssignment);
    }

    public function test_personnel_cannot_be_assigned_to_overlapping_standalone_schedules(): void
    {
        $pic = $this->user('pic@indosakti.com');
        $firstSchedule = $this->schedule([
            'event_name' => 'Event Pertama',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'team_number' => 1,
        ]);
        $secondSchedule = $this->schedule([
            'event_name' => 'Event Kedua',
            'start_time' => '10:30',
            'end_time' => '12:30',
            'team_number' => 1,
        ]);
        $teamLeader = Personnel::query()->where('name', 'Team Leader 1')->firstOrFail();
        $spg = Personnel::query()->where('name', 'SPG 1')->firstOrFail();

        $this->actingAs($pic)
            ->put(route('team-schedules.members.update', $firstSchedule), [
                'team_leader_personnel_id' => $teamLeader->id,
                'spg_personnel_id' => $spg->id,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($pic)
            ->put(route('team-schedules.members.update', $secondSchedule), [
                'team_leader_personnel_id' => $teamLeader->id,
                'spg_personnel_id' => $spg->id,
            ])
            ->assertSessionHasErrors('team_leader_personnel_id');

        $this->assertDatabaseMissing('team_schedule_members', [
            'team_schedule_id' => $secondSchedule->id,
            'personnel_id' => $teamLeader->id,
        ]);
    }

    public function test_personnel_cannot_be_assigned_when_an_existing_event_overlaps(): void
    {
        $pic = $this->user('pic@indosakti.com');
        $permitter = $this->user('permitter@indosakti.com');
        $schedule = $this->schedule([
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);
        $teamLeader = Personnel::query()->where('name', 'Team Leader 1')->firstOrFail();
        $spg = Personnel::query()->where('name', 'SPG 1')->firstOrFail();
        $event = Event::create([
            'event_code' => Event::generateCode(),
            'event_name' => 'Event Existing',
            'event_date' => $schedule->event_date->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'status' => EventStatus::PLANNING,
            'created_by' => $permitter->id,
        ]);
        EventTeamMember::create([
            'event_id' => $event->id,
            'personnel_id' => $teamLeader->id,
            'position' => 'Team Leader',
            'assigned_by' => $pic->id,
        ]);

        $this->actingAs($pic)
            ->put(route('team-schedules.members.update', $schedule), [
                'team_leader_personnel_id' => $teamLeader->id,
                'spg_personnel_id' => $spg->id,
            ])
            ->assertSessionHasErrors('team_leader_personnel_id');

        $this->assertDatabaseMissing('team_schedule_members', [
            'team_schedule_id' => $schedule->id,
            'personnel_id' => $teamLeader->id,
        ]);
    }

    public function test_permitter_cannot_reuse_a_team_number_for_the_same_event_and_date(): void
    {
        $permitter = $this->user('permitter@indosakti.com');
        $payload = [
            'event_name' => 'Event Nomor Tim',
            'brand_id' => Brand::query()->firstOrFail()->id,
            'event_date' => today()->addDays(30)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'venue' => 'Lokasi Event',
            'team_number' => 3,
        ];

        $this->actingAs($permitter)
            ->post(route('team-schedules.store'), $payload)
            ->assertSessionHasNoErrors();

        $this->actingAs($permitter)
            ->post(route('team-schedules.store'), array_merge($payload, ['brand_id' => null]))
            ->assertSessionHasErrors('team_number');

        $this->assertDatabaseCount('team_schedules', 1);
    }

    public function test_team_role_sees_only_its_standalone_schedule(): void
    {
        $schedule = $this->schedule();
        $otherSchedule = $this->schedule([
            'event_name' => 'Jadwal Personel Lain',
            'team_number' => 2,
        ]);
        $teamLeader = Personnel::query()->where('name', 'Team Leader 1')->firstOrFail();
        $spg = Personnel::query()->where('name', 'SPG 1')->firstOrFail();

        $schedule->members()->create([
            'personnel_id' => $teamLeader->id,
            'position' => 'Team Leader',
            'assigned_by' => $this->user('pic@indosakti.com')->id,
        ]);
        $schedule->members()->create([
            'personnel_id' => $spg->id,
            'position' => 'SPG',
            'assigned_by' => $this->user('pic@indosakti.com')->id,
        ]);

        $this->actingAs($teamLeader->user)
            ->get(route('team.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('standaloneSchedules.upcoming.0.team_label', 'Tim 1')
                ->where('standaloneSchedules.upcoming.0.my_position', 'Team Leader')
                ->has('standaloneSchedules.upcoming', 1));

        $this->assertModelExists($otherSchedule);
    }

    public function test_admin_event_can_monitor_schedules_without_editing_them(): void
    {
        $schedule = $this->schedule();
        $schedule->update(['remark' => 'Catatan internal PIC']);

        $this->actingAs($this->user('admin.event@indosakti.com'))
            ->get(route('team-schedules.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('rows.data.0.id', $schedule->id)
                ->where('canMonitor', true)
                ->where('canManage', false)
                ->where('canAssignMembers', false)
                ->where('rows.data.0.remark', null));
    }

    public function test_pic_cannot_create_schedules_and_permitter_cannot_assign_members(): void
    {
        $pic = $this->user('pic@indosakti.com');
        $permitter = $this->user('permitter@indosakti.com');
        $schedule = $this->schedule();

        $this->actingAs($pic)
            ->post(route('team-schedules.store'), [])
            ->assertForbidden();

        $this->actingAs($permitter)
            ->put(route('team-schedules.members.update', $schedule), [])
            ->assertForbidden();

        $this->actingAs($permitter)
            ->patch(route('team-schedules.remark', $schedule), ['remark' => 'Bukan PIC'])
            ->assertForbidden();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    /** @param array<string, mixed> $overrides */
    private function schedule(array $overrides = []): TeamSchedule
    {
        return TeamSchedule::create(array_merge([
            'event_name' => 'Event Mandiri',
            'brand_id' => Brand::query()->firstOrFail()->id,
            'event_date' => today()->addDays(30)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'venue' => 'Lokasi Event',
            'location' => 'Jakarta',
            'team_number' => 1,
            'pic_id' => $this->user('pic@indosakti.com')->id,
            'created_by' => $this->user('permitter@indosakti.com')->id,
        ], $overrides));
    }
}
