<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\ActivityReport;
use App\Models\DocumentReport;
use App\Models\Event;
use App\Models\QuickReport;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use ZipArchive;

class TeamReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_pic_and_admin_event_can_open_team_reports_by_date(): void
    {
        $team = $this->user('team@indosakti.com');
        $date = now()->subDay()->toDateString();
        QuickReport::create([
            'user_id' => $team->id,
            'title' => 'Laporan lapangan',
            'manual_variant' => 'general',
            'manual_venue' => 'Venue Testing',
            'manual_activity_date' => $date,
            'sampling_target' => 80,
            'sampling_actual' => 75,
            'selling_target' => 125000,
            'selling_actual' => 110000,
            'learning' => 'Aktivasi berjalan baik.',
            'team_members' => [
                ['name' => 'Anggota Satu', 'position' => 'SPG'],
                ['name' => 'Anggota Dua', 'position' => 'CREW'],
            ],
        ]);

        foreach (['pic@indosakti.com', 'admin.event@indosakti.com'] as $email) {
            $this->actingAs($this->user($email))
                ->get(route('team-reports.index', ['date' => $date]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('TeamReports/Index')
                    ->where('selectedDate', $date)
                    ->where('reports.0.type', 'quick')
                    ->where('reports.0.account_name', 'Tim Lapangan')
                    ->where('reports.0.members.0', 'Anggota Satu (SPG)')
                    ->where('reports.0.members.1', 'Anggota Dua (CREW)'));
        }
    }

    public function test_pic_and_admin_event_can_open_quick_report_details_from_team_reports(): void
    {
        Storage::fake('local');
        $team = $this->user('team@indosakti.com');
        $manualReport = QuickReport::create([
            'user_id' => $team->id,
            'title' => 'Laporan kegiatan manual',
            'manual_variant' => 'general',
            'manual_venue' => 'Venue Testing',
            'manual_activity_date' => now()->toDateString(),
        ]);
        $media = $manualReport->media()->create([
            'type' => 'photo',
            'original_name' => 'foto.jpg',
            'path' => 'quick-reports/foto.jpg',
            'mime' => 'image/jpeg',
            'size' => 5,
        ]);
        Storage::disk('local')->put($media->path, 'photo');
        $event = Event::create([
            'event_code' => 'EVT-OTHER-PIC',
            'event_name' => 'Event PIC lain',
            'status' => EventStatus::ONGOING,
            'pic_id' => $this->user('admin.event@indosakti.com')->id,
            'event_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
        ]);
        $eventReport = QuickReport::create([
            'event_id' => $event->id,
            'user_id' => $team->id,
            'title' => 'Laporan event PIC lain',
            'manual_activity_date' => now()->toDateString(),
        ]);

        foreach (['pic@indosakti.com', 'admin.event@indosakti.com'] as $email) {
            $user = $this->user($email);

            $indexResponse = $this->actingAs($user)
                ->get(route('team-reports.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->has('reports', 2));

            $reports = collect($indexResponse->inertiaProps('reports'));
            foreach ([$manualReport, $eventReport] as $report) {
                $this->assertSame(
                    route('quick-reports.show', $report),
                    $reports->firstWhere('id', $report->id)['detail_url'],
                );

                $this->actingAs($user)
                    ->get(route('quick-reports.show', $report))
                    ->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('QuickReports/Show')
                        ->where('report.id', $report->id));
            }

            $this->actingAs($user)
                ->get(route('quick-reports.media', [$manualReport, $media]))
                ->assertOk()
                ->assertHeader('content-type', 'image/jpeg');
        }
    }

    public function test_team_cannot_open_team_reports(): void
    {
        $this->actingAs($this->user('team@indosakti.com'))
            ->get(route('team-reports.index'))
            ->assertForbidden();
    }

    public function test_team_report_download_contains_member_and_account_columns(): void
    {
        $team = $this->user('team@indosakti.com');
        QuickReport::create([
            'user_id' => $team->id,
            'title' => 'Laporan lapangan',
            'manual_variant' => 'general',
            'manual_venue' => 'Venue Testing',
            'manual_activity_date' => '2026-11-23',
            'team_members' => [
                ['name' => 'Anggota Satu', 'position' => 'SPG'],
                ['name' => 'Anggota Dua', 'position' => 'CREW'],
            ],
        ]);

        $response = $this->actingAs($this->user('pic@indosakti.com'))
            ->get(route('team-reports.download', ['date' => '2026-11-23']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Nama Anggota Tim', $content);
        $this->assertStringContainsString('Nama Akun Tim', $content);
        $this->assertStringContainsString('Anggota Satu (SPG), Anggota Dua (CREW)', $content);
        $this->assertStringContainsString('Tim Lapangan', $content);
        $this->assertStringContainsString('team@indosakti.com', $content);
    }

    public function test_pic_and_admin_event_can_preview_report_files_and_download_them_in_one_zip_folder(): void
    {
        Storage::fake('local');
        $team = $this->user('team@indosakti.com');
        $date = now()->toDateString();
        $documentReport = DocumentReport::create([
            'user_id' => $team->id,
            'venue_name' => 'Venue Dokumentasi',
        ]);
        $photo = $documentReport->documents()->create([
            'category' => 'photo',
            'original_name' => 'foto.jpg',
            'path' => 'document-reports/foto.jpg',
            'mime' => 'image/jpeg',
            'size' => 5,
            'uploaded_by' => $team->id,
        ]);
        Storage::disk('local')->put($photo->path, 'photo');

        $activityReport = ActivityReport::create([
            'user_id' => $team->id,
            'venue_name' => 'Venue Activity',
        ]);
        $video = $activityReport->documents()->create([
            'category' => 'video',
            'original_name' => 'video.mp4',
            'path' => 'activity-reports/video.mp4',
            'mime' => 'video/mp4',
            'size' => 5,
            'uploaded_by' => $team->id,
        ]);
        Storage::disk('local')->put($video->path, 'video');

        $quickReport = QuickReport::create([
            'user_id' => $team->id,
            'title' => 'Quick Report',
            'manual_activity_date' => $date,
            'photo_path' => 'quick-reports/quick-legacy.jpg',
        ]);
        Storage::disk('local')->put($quickReport->photo_path, 'legacy-photo');
        $quickVideo = $quickReport->media()->create([
            'type' => 'video',
            'original_name' => 'quick-video.mp4',
            'path' => 'quick-reports/quick-video.mp4',
            'mime' => 'video/mp4',
            'size' => 5,
        ]);
        Storage::disk('local')->put($quickVideo->path, 'quick-video');

        $pic = $this->user('pic@indosakti.com');
        $this->actingAs($pic)
            ->get(route('team-reports.document', ['dokumen', $documentReport->id, $photo->id]))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');
        $this->actingAs($pic)
            ->get(route('team-reports.document', ['quick', $quickReport->id, $quickVideo->id]))
            ->assertOk()
            ->assertHeader('content-type', 'video/mp4');
        $this->actingAs($pic)
            ->get(route('team-reports.document', ['quick', $quickReport->id, $quickVideo->id, 'download' => 1]))
            ->assertDownload('quick-video.mp4');
        $this->actingAs($pic)
            ->get(route('team-reports.quick-photo', $quickReport->id))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');

        $this->actingAs($pic)
            ->get(route('team-reports.index', ['date' => $date]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('downloadDocumentsUrl', route('team-reports.documents.download', ['date' => $date]))
                ->has('reports', 3)
                ->where('reports.0.files.0.mime', 'image/jpeg')
                ->where('reports.1.files.0.mime', 'video/mp4')
                ->where('reports.2.files.0.name', 'quick-video.mp4')
                ->where('reports.2.files.1.name', 'quick-legacy.jpg')
                ->where('reports.0.download_archive_url', route('team-reports.report-download', ['dokumen', $documentReport->id])));

        $downloadResponse = $this->actingAs($pic)
            ->get(route('team-reports.documents.download', ['date' => $date]))
            ->assertOk()
            ->assertDownload("dokumen-laporan-tim-{$date}.zip");

        $archivePath = $downloadResponse->baseResponse->getFile()->getPathname();
        $archive = new ZipArchive;

        try {
            $this->assertTrue($archive->open($archivePath));
            $entries = [];

            for ($index = 0; $index < $archive->numFiles; $index++) {
                $entries[] = $archive->getNameIndex($index);
            }

            $this->assertCount(4, $entries);
            foreach ($entries as $entry) {
                $this->assertStringStartsWith('Laporan-Tim/', $entry);
            }
            $this->assertTrue(collect($entries)->contains(fn (string $entry): bool => str_contains($entry, 'Laporan-Dokumen/')));
            $this->assertTrue(collect($entries)->contains(fn (string $entry): bool => str_contains($entry, 'Laporan-Activity/')));
            $this->assertSame(2, collect($entries)->filter(fn (string $entry): bool => str_contains($entry, 'Quick-Report/'))->count());
        } finally {
            $archive->close();
            if (is_file($archivePath)) {
                unlink($archivePath);
            }
        }

        $this->actingAs($pic)
            ->get(route('team-reports.document', ['dokumen', $documentReport->id, $photo->id, 'download' => 1]))
            ->assertDownload('foto.jpg');

        $singleReportResponse = $this->actingAs($pic)
            ->get(route('team-reports.report-download', ['dokumen', $documentReport->id]))
            ->assertOk()
            ->assertDownload('Venue Dokumentasi.zip');
        $singleArchivePath = $singleReportResponse->baseResponse->getFile()->getPathname();
        $singleArchive = new ZipArchive;

        try {
            $this->assertTrue($singleArchive->open($singleArchivePath));
            $this->assertCount(1, array_filter(array_map(
                fn (int $index): string => $singleArchive->getNameIndex($index),
                range(0, $singleArchive->numFiles - 1),
            )));
            $this->assertSame(
                "Venue Dokumentasi/{$photo->id}_foto.jpg",
                $singleArchive->getNameIndex(0),
            );
        } finally {
            $singleArchive->close();
            if (is_file($singleArchivePath)) {
                unlink($singleArchivePath);
            }
        }

        $adminResponse = $this->actingAs($this->user('admin.event@indosakti.com'))
            ->get(route('team-reports.documents.download', ['date' => $date]))
            ->assertOk()
            ->assertDownload("dokumen-laporan-tim-{$date}.zip");
        $adminArchivePath = $adminResponse->baseResponse->getFile()->getPathname();
        if (is_file($adminArchivePath)) {
            unlink($adminArchivePath);
        }
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
