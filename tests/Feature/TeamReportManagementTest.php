<?php

namespace Tests\Feature;

use App\Models\ActivityReport;
use App\Models\DocumentReport;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TeamReportManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public static function reportTypes(): array
    {
        return [
            'document report' => [DocumentReport::class, 'document-reports'],
            'activity report' => [ActivityReport::class, 'activity-reports'],
        ];
    }

    #[DataProvider('reportTypes')]
    public function test_team_can_edit_report_and_manage_its_photos(string $modelClass, string $routePrefix): void
    {
        Storage::fake('local');
        $team = $this->user('team@indosakti.com');
        $report = $modelClass::create([
            'user_id' => $team->id,
            'venue_name' => 'Venue Lama',
        ]);
        $report->members()->create(['name' => 'Anggota Lama', 'position' => 'TL']);
        $photo = $report->documents()->create([
            'category' => 'photo',
            'original_name' => 'lama.jpg',
            'path' => 'report-media/lama.jpg',
            'mime' => 'image/jpeg',
            'size' => 10,
            'uploaded_by' => $team->id,
        ]);
        Storage::disk('local')->put($photo->path, 'photo');

        $this->actingAs($team)
            ->post(route("{$routePrefix}.photos.store", $report), [
                'photos' => [UploadedFile::fake()->image('baru.jpg')],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($team)
            ->put(route("{$routePrefix}.update", $report), [
                'venue_name' => 'Venue Baru',
                'members' => [
                    ['name' => 'Anggota Baru', 'position' => 'SPG'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($team)
            ->delete(route("{$routePrefix}.documents.destroy", [$report, $photo]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Venue Baru', $report->fresh()->venue_name);
        $this->assertSame('Anggota Baru', $report->members()->firstOrFail()->name);
        $this->assertModelMissing($photo);
        Storage::disk('local')->assertMissing('report-media/lama.jpg');
        $this->assertDatabaseCount('documents', 1);
    }

    #[DataProvider('reportTypes')]
    public function test_team_cannot_manage_another_users_report_photos(string $modelClass, string $routePrefix): void
    {
        Storage::fake('local');
        $owner = $this->user('team@indosakti.com');
        $otherTeam = $this->user('tl@indosakti.com');
        $report = $modelClass::create([
            'user_id' => $owner->id,
            'venue_name' => 'Venue Pemilik',
        ]);
        $photo = $report->documents()->create([
            'category' => 'photo',
            'original_name' => 'private.jpg',
            'path' => 'report-media/private.jpg',
            'mime' => 'image/jpeg',
            'size' => 10,
            'uploaded_by' => $owner->id,
        ]);
        Storage::disk('local')->put($photo->path, 'photo');

        $this->actingAs($otherTeam)
            ->delete(route("{$routePrefix}.documents.destroy", [$report, $photo]))
            ->assertForbidden();

        $this->assertModelExists($photo);
        Storage::disk('local')->assertExists($photo->path);
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
