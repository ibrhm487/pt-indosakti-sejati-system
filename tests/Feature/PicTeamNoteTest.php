<?php

namespace Tests\Feature;

use App\Models\PicTeamNote;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PicTeamNoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_pic_can_create_edit_and_delete_manual_member_notes(): void
    {
        $pic = $this->user('pic@indosakti.com');
        $payload = [
            'event_date' => today()->addDays(3)->toDateString(),
            'venue_name' => 'Aula Sekolah Contoh',
            'member_names' => "Ayu - Team Leader\nSari - SPG",
            'remark' => 'Datang pukul 07.00.',
        ];

        $this->actingAs($pic)
            ->post(route('pic-team-notes.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $note = PicTeamNote::query()->where('created_by', $pic->id)->firstOrFail();
        $this->assertDatabaseHas('pic_team_notes', [
            'id' => $note->id,
            'venue_name' => 'Aula Sekolah Contoh',
            'member_names' => "Ayu - Team Leader\nSari - SPG",
            'created_by' => $pic->id,
        ]);

        $this->actingAs($pic)
            ->get(route('pic-team-notes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PicTeamNotes/Index')
                ->where('rows.data.0.venue_name', 'Aula Sekolah Contoh')
                ->where('rows.data.0.member_names', "Ayu - Team Leader\nSari - SPG"));

        $this->actingAs($pic)
            ->put(route('pic-team-notes.update', $note), [
                ...$payload,
                'member_names' => "Ayu - Team Leader\nSari - SPG\nDina - SPG",
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame("Ayu - Team Leader\nSari - SPG\nDina - SPG", $note->fresh()->member_names);

        $this->actingAs($pic)
            ->delete(route('pic-team-notes.destroy', $note))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($note);
    }

    public function test_only_pic_can_access_notes_and_pic_records_are_private(): void
    {
        $pic = $this->user('pic@indosakti.com');
        $otherPicRole = Role::query()->where('slug', 'pic')->firstOrFail();
        $otherPic = User::factory()->create(['active_role_id' => $otherPicRole->id]);
        $otherPic->roles()->attach($otherPicRole);
        $note = PicTeamNote::create([
            'event_date' => today()->addDays(3)->toDateString(),
            'venue_name' => 'Venue PIC Lain',
            'member_names' => 'Nama Anggota',
            'remark' => null,
            'created_by' => $otherPic->id,
        ]);

        $this->actingAs($this->user('permitter@indosakti.com'))
            ->get(route('pic-team-notes.index'))
            ->assertForbidden();

        $this->actingAs($pic)
            ->get(route('pic-team-notes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PicTeamNotes/Index')
                ->where('rows.data', []));

        $this->actingAs($pic)
            ->put(route('pic-team-notes.update', $note), [
                'event_date' => today()->addDays(3)->toDateString(),
                'venue_name' => 'Venue Berubah',
                'member_names' => 'Nama Anggota',
            ])
            ->assertNotFound();

        $this->actingAs($pic)
            ->delete(route('pic-team-notes.destroy', $note))
            ->assertNotFound();

        $this->assertModelExists($note);
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
