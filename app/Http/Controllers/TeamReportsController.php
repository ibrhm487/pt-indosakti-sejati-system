<?php

namespace App\Http\Controllers;

use App\Models\ActivityReport;
use App\Models\Document;
use App\Models\DocumentReport;
use App\Models\QuickReport;
use App\Models\QuickReportMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class TeamReportsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            in_array($user->activeRoleSlug(), ['admin_event', 'pic'], true)
                && $user->hasPermission('team_reports.view'),
            403,
        );

        $filters = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $reports = $this->collectReports($filters['date'] ?? null);
        $availableDates = $this->collectReports(null)->pluck('date')->unique()->sortDesc()->values();

        return Inertia::render('TeamReports/Index', [
            'reports' => $reports->values(),
            'selectedDate' => $filters['date'] ?? '',
            'availableDates' => $availableDates,
            'downloadUrl' => route('team-reports.download', array_filter(['date' => $filters['date'] ?? null])),
            'downloadDocumentsUrl' => route('team-reports.documents.download', array_filter(['date' => $filters['date'] ?? null])),
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            in_array($user->activeRoleSlug(), ['admin_event', 'pic'], true)
                && $user->hasPermission('team_reports.view'),
            403,
        );

        $filters = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $filters['date'] ?? null;
        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Tanggal', 'Jam Upload', 'Jenis Laporan', 'Venue / Kegiatan', 'Nama Anggota Tim', 'Nama Akun Tim', 'Email Akun', 'Rincian Laporan', 'File Dokumentasi']);

        foreach ($this->collectReports($date) as $report) {
            fputcsv($output, [
                $report['date'],
                $report['uploaded_at'],
                $report['type_label'],
                $report['venue'],
                implode(', ', $report['members']),
                $report['account_name'],
                $report['account_email'],
                $report['details'],
                implode(', ', collect($report['files'])->pluck('name')->all()),
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        $suffix = $date ?: 'semua-tanggal';

        return response()->streamDownload(
            static function () use ($csv): void {
                echo $csv;
            },
            "laporan-tim-{$suffix}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function downloadDocuments(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless(
            in_array($user->activeRoleSlug(), ['admin_event', 'pic'], true)
                && $user->hasPermission('team_reports.view'),
            403,
        );

        $filters = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $filters['date'] ?? null;
        $reportGroups = DocumentReport::query()
            ->with('documents')
            ->when($date, fn ($query) => $query->whereDate('created_at', $date))
            ->latest()
            ->get()
            ->map(fn (DocumentReport $report): array => [
                'report' => $report,
                'folder' => 'Laporan-Dokumen',
                'venue' => $report->venue_name,
                'files' => $report->documents->map(fn (Document $document): array => [
                    'id' => $document->id,
                    'path' => $document->path,
                    'name' => $document->original_name,
                ]),
            ])
            ->concat(
                ActivityReport::query()
                    ->with('documents')
                    ->when($date, fn ($query) => $query->whereDate('created_at', $date))
                    ->latest()
                    ->get()
                    ->map(fn (ActivityReport $report): array => [
                        'report' => $report,
                        'folder' => 'Laporan-Activity',
                        'venue' => $report->venue_name,
                        'files' => $report->documents->map(fn (Document $document): array => [
                            'id' => $document->id,
                            'path' => $document->path,
                            'name' => $document->original_name,
                        ]),
                    ]),
            )
            ->concat(
                QuickReport::query()
                    ->with(['media', 'event.venue'])
                    ->when($date, fn ($query) => $query->where(function ($query) use ($date): void {
                        $query->whereDate('manual_activity_date', $date)
                            ->orWhere(function ($query) use ($date): void {
                                $query->whereNull('manual_activity_date')
                                    ->whereDate('created_at', $date);
                            });
                    }))
                    ->latest()
                    ->get()
                    ->map(function (QuickReport $report): array {
                        $files = $report->media
                            ->map(fn (QuickReportMedia $media): array => [
                                'id' => $media->id,
                                'path' => $media->path,
                                'name' => $media->original_name,
                            ])
                            ->values();

                        if ($report->photo_path && ! $report->media->contains('type', QuickReportMedia::TYPE_PHOTO)) {
                            $legacyDisk = Storage::disk('local')->exists($report->photo_path) ? 'local' : 'public';
                            $files->push([
                                'id' => 'legacy-photo',
                                'path' => $report->photo_path,
                                'name' => basename(str_replace('\\', '/', $report->photo_path)),
                                'disk' => $legacyDisk,
                            ]);
                        }

                        return [
                            'report' => $report,
                            'folder' => 'Quick-Report',
                            'venue' => $this->quickReportVenue($report),
                            'files' => $files,
                        ];
                    }),
            )
            ->map(function (array $group): array {
                $report = $group['report'];
                $dateFolder = $report->created_at?->format('Y-m-d') ?? 'tanpa-tanggal';
                $venueFolder = $this->safeFolderName($group['venue']);

                return [
                    ...$group,
                    'directory' => "Laporan-Tim/{$group['folder']}/{$dateFolder}_{$venueFolder}-{$report->id}",
                ];
            });

        $suffix = $date ?: 'semua-tanggal';

        return $this->createZipDownload($reportGroups, "dokumen-laporan-tim-{$suffix}.zip");
    }

    public function downloadReport(Request $request, string $type, int $reportId): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless(
            in_array($user->activeRoleSlug(), ['admin_event', 'pic'], true)
                && $user->hasPermission('team_reports.view'),
            403,
        );

        $group = match ($type) {
            'quick' => $this->quickReportArchiveGroup(
                QuickReport::query()->with(['media', 'event.venue'])->findOrFail($reportId),
            ),
            'dokumen' => $this->uploadedReportArchiveGroup(
                DocumentReport::query()->with('documents')->findOrFail($reportId),
            ),
            'activity' => $this->uploadedReportArchiveGroup(
                ActivityReport::query()->with('documents')->findOrFail($reportId),
            ),
            default => abort(404),
        };
        $folder = $this->safeFolderName($group['venue']);
        $group['directory'] = $folder;

        return $this->createZipDownload(collect([$group]), "{$folder}.zip");
    }

    public function document(Request $request, string $type, int $reportId, int $documentId): mixed
    {
        $user = $request->user();
        abort_unless(
            in_array($user->activeRoleSlug(), ['admin_event', 'pic'], true)
                && $user->hasPermission('team_reports.view'),
            403,
        );

        if ($type === 'quick') {
            $report = QuickReport::query()->findOrFail($reportId);
            $media = $report->media()->findOrFail($documentId);

            abort_unless(Storage::disk('local')->exists($media->path), 404);

            return Storage::disk('local')->response(
                $media->path,
                $media->original_name,
                ['Content-Type' => $media->mime ?? 'application/octet-stream'],
                $request->boolean('download') ? 'attachment' : 'inline',
            );
        }

        $model = match ($type) {
            'dokumen' => DocumentReport::class,
            'activity' => ActivityReport::class,
            default => abort(404),
        };
        $report = $model::query()->findOrFail($reportId);
        $document = Document::query()->findOrFail($documentId);

        abort_unless(
            $document->documentable_type === $report->getMorphClass()
                && (int) $document->documentable_id === (int) $report->id,
            404,
        );
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response(
            $document->path,
            $document->original_name,
            ['Content-Type' => $document->mime ?? 'application/octet-stream'],
            $request->boolean('download') ? 'attachment' : 'inline',
        );
    }

    public function quickPhoto(Request $request, int $reportId): mixed
    {
        $user = $request->user();
        abort_unless(
            in_array($user->activeRoleSlug(), ['admin_event', 'pic'], true)
                && $user->hasPermission('team_reports.view'),
            403,
        );

        $report = QuickReport::query()->findOrFail($reportId);
        abort_unless($report->photo_path, 404);

        $disk = Storage::disk('local')->exists($report->photo_path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($report->photo_path), 404);
        $mime = Storage::disk($disk)->mimeType($report->photo_path);

        return Storage::disk($disk)->response(
            $report->photo_path,
            basename(str_replace('\\', '/', $report->photo_path)),
            ['Content-Type' => is_string($mime) ? $mime : 'application/octet-stream'],
            $request->boolean('download') ? 'attachment' : 'inline',
        );
    }

    private function uploadedReportArchiveGroup(DocumentReport|ActivityReport $report): array
    {
        return [
            'venue' => $report->venue_name,
            'files' => $report->documents->map(fn (Document $document): array => [
                'id' => $document->id,
                'path' => $document->path,
                'name' => $document->original_name,
                'disk' => 'local',
            ]),
        ];
    }

    private function quickReportArchiveGroup(QuickReport $report): array
    {
        return [
            'venue' => $this->quickReportVenue($report),
            'files' => $this->quickReportArchiveFiles($report),
        ];
    }

    private function quickReportArchiveFiles(QuickReport $report): Collection
    {
        $files = $report->media
            ->map(fn (QuickReportMedia $media): array => [
                'id' => $media->id,
                'path' => $media->path,
                'name' => $media->original_name,
                'category' => $media->type,
                'mime' => $media->mime,
                'disk' => 'local',
            ])
            ->values();

        if ($report->photo_path && ! $report->media->contains('type', QuickReportMedia::TYPE_PHOTO)) {
            $disk = Storage::disk('local')->exists($report->photo_path) ? 'local' : 'public';
            $mime = Storage::disk($disk)->exists($report->photo_path)
                ? Storage::disk($disk)->mimeType($report->photo_path)
                : null;
            $files->push([
                'id' => 'legacy-photo',
                'path' => $report->photo_path,
                'name' => basename(str_replace('\\', '/', $report->photo_path)),
                'category' => 'photo',
                'mime' => is_string($mime) ? $mime : null,
                'disk' => $disk,
            ]);
        }

        return $files;
    }

    private function quickReportVenue(QuickReport $report): string
    {
        $schoolVenue = collect($report->school_venues ?? [])
            ->pluck('venue_name')
            ->filter()
            ->implode(' - ');

        return $report->manual_venue
            ?: ($schoolVenue ?: $report->event?->venue?->name ?: $report->title);
    }

    private function safeFolderName(?string $venue): string
    {
        $folder = str_replace(['/', '\\'], '-', trim($venue ?? ''));
        $folder = preg_replace('/[<>:"|?*\x00-\x1F]/u', '-', $folder) ?? '';
        $folder = trim($folder, ' .-');

        return $folder !== '' ? $folder : 'Laporan';
    }

    /** @param Collection<int, array<string, mixed>> $groups */
    private function createZipDownload(Collection $groups, string $archiveName): BinaryFileResponse
    {
        $archivePath = tempnam(sys_get_temp_dir(), 'team-reports-');

        if ($archivePath === false) {
            throw new RuntimeException('Unable to create a temporary team report archive.');
        }

        $archive = new ZipArchive;

        if ($archive->open($archivePath, ZipArchive::OVERWRITE) !== true) {
            unlink($archivePath);
            throw new RuntimeException('Unable to open the team report archive.');
        }

        $fileCount = 0;

        try {
            foreach ($groups as $group) {
                foreach ($group['files'] as $file) {
                    $disk = $file['disk'] ?? 'local';
                    abort_unless(Storage::disk($disk)->exists($file['path']), 404);

                    $fileName = basename(str_replace('\\', '/', $file['name']));
                    $archiveFilePath = implode('/', [
                        $group['directory'],
                        $file['id'].'_'.$fileName,
                    ]);

                    if (! $archive->addFile(Storage::disk($disk)->path($file['path']), $archiveFilePath)) {
                        throw new RuntimeException('Unable to add a report document to the archive.');
                    }

                    $fileCount++;
                }
            }
        } catch (Throwable $exception) {
            $archive->close();
            if (is_file($archivePath)) {
                unlink($archivePath);
            }

            throw $exception;
        }

        if (! $archive->close()) {
            unlink($archivePath);
            throw new RuntimeException('Unable to finish the team report archive.');
        }

        if ($fileCount === 0) {
            unlink($archivePath);
            abort(404, 'Belum ada dokumentasi untuk diunduh.');
        }

        return response()
            ->download($archivePath, $archiveName, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function collectReports(?string $date): Collection
    {
        $documents = DocumentReport::query()
            ->with(['user:id,name,email', 'members', 'documents'])
            ->when($date, fn ($query) => $query->whereDate('created_at', $date))
            ->latest()
            ->get()
            ->map(fn (DocumentReport $report): array => $this->uploadedReportData($report, 'dokumen'));

        $activities = ActivityReport::query()
            ->with(['user:id,name,email', 'members', 'documents'])
            ->when($date, fn ($query) => $query->whereDate('created_at', $date))
            ->latest()
            ->get()
            ->map(fn (ActivityReport $report): array => $this->uploadedReportData($report, 'activity'));

        $quickReports = QuickReport::query()
            ->with(['user:id,name,email', 'event.brand:id,name', 'event.venue:id,name,city', 'event.eventType:id,slug,name', 'media'])
            ->when($date, fn ($query) => $query->where(function ($query) use ($date): void {
                $query->whereDate('manual_activity_date', $date)
                    ->orWhere(function ($query) use ($date): void {
                        $query->whereNull('manual_activity_date')
                            ->whereDate('created_at', $date);
                    });
            }))
            ->latest()
            ->get()
            ->map(function (QuickReport $report): array {
                $variant = $report->manual_variant ?? $report->event?->eventType?->name ?? 'Quick Report';
                $venues = $report->school_venues ?? [];
                $venue = $this->quickReportVenue($report);
                $additionalData = array_filter([
                    'Konsumen' => $report->consumer_count,
                    'Non konsumen' => $report->non_consumer_count,
                    'Target switching' => $report->switching_target,
                    'Actual switching' => $report->switching_actual,
                    'Scan barcode' => $report->barcode_scans,
                    'Selling booth' => [$report->booth_package_1, $report->booth_package_2, $report->booth_package_3],
                    'Selling toko' => [$report->store_package_1, $report->store_package_2, $report->store_package_3],
                ], fn ($value) => $value !== null);
                $details = [
                    'Brand' => $report->manual_brand ?? $report->event?->brand?->name,
                    'Jenis' => $variant,
                    'KPI sampling' => ($report->sampling_actual ?? 0).' / '.($report->sampling_target ?? 0),
                    'Target selling' => $report->selling_target,
                    'Actual selling' => $report->selling_actual,
                    'Catatan learning' => $report->learning,
                ];
                if ($venues !== []) {
                    $details['Rincian per sekolah'] = $venues;
                }
                if ($report->variantIsInStore ?? false) {
                    // Kept intentionally empty: all KPI fields are included below for every type.
                }
                $details['Data tambahan'] = $additionalData;
                $members = collect($report->team_members ?? [])
                    ->map(function (mixed $member): string {
                        if (is_string($member)) {
                            return $member;
                        }

                        if (! is_array($member)) {
                            return '';
                        }

                        $name = trim((string) ($member['name'] ?? ''));
                        $position = trim((string) ($member['position'] ?? ''));

                        return $position === '' ? $name : "{$name} ({$position})";
                    })
                    ->filter()
                    ->values();

                if ($members->isEmpty() && $report->user) {
                    $members->push($report->user->name);
                }
                $files = $this->quickReportArchiveFiles($report)
                    ->map(fn (array $file): array => [
                        'id' => $file['id'] === 'legacy-photo' ? 'legacy-photo-'.$report->id : (int) $file['id'],
                        'name' => $file['name'],
                        'category' => $file['category'],
                        'mime' => $file['mime'],
                        'view_url' => $file['id'] === 'legacy-photo'
                            ? route('team-reports.quick-photo', $report->id)
                            : route('team-reports.document', ['quick', $report->id, $file['id']]),
                        'download_url' => $file['id'] === 'legacy-photo'
                            ? route('team-reports.quick-photo', [$report->id, 'download' => 1])
                            : route('team-reports.document', ['quick', $report->id, $file['id'], 'download' => 1]),
                    ])
                    ->values();

                return [
                    'id' => (int) $report->id,
                    'date' => $report->manual_activity_date?->toDateString() ?? $report->created_at?->toDateString(),
                    'uploaded_at' => $report->created_at?->format('H:i'),
                    'type' => 'quick',
                    'type_label' => 'Quick Report',
                    'venue' => $venue,
                    'account_name' => $report->user?->name ?? 'Pengguna tidak diketahui',
                    'account_email' => $report->user?->email ?? '',
                    'members' => $members->all(),
                    'details' => json_encode(array_filter($details, fn ($value) => $value !== null), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '',
                    'files' => $files->all(),
                    'detail_url' => route('quick-reports.show', $report),
                    'download_archive_url' => $files->isNotEmpty()
                        ? route('team-reports.report-download', ['quick', $report->id])
                        : null,
                ];
            });

        return $documents->concat($activities)->concat($quickReports)
            ->sortByDesc(fn (array $report) => $report['date'].' '.$report['uploaded_at'])
            ->values();
    }

    /** @return array<string, mixed> */
    private function uploadedReportData(DocumentReport|ActivityReport $report, string $type): array
    {
        $members = $report->members->map(fn ($member): string => trim("{$member->name} ({$member->position})"))->values()->all();
        $files = $report->documents->map(fn (Document $document): array => [
            'id' => (int) $document->id,
            'name' => $document->original_name,
            'category' => $document->category,
            'mime' => $document->mime,
            'view_url' => route('team-reports.document', [$type, $report->id, $document->id]),
            'download_url' => route('team-reports.document', [$type, $report->id, $document->id, 'download' => 1]),
        ])->values()->all();

        return [
            'id' => (int) $report->id,
            'date' => $report->created_at?->toDateString(),
            'uploaded_at' => $report->created_at?->format('H:i'),
            'type' => $type,
            'type_label' => $type === 'dokumen' ? 'Laporan Dokumen' : 'Laporan Activity',
            'venue' => $report->venue_name,
            'account_name' => $report->user?->name ?? 'Pengguna tidak diketahui',
            'account_email' => $report->user?->email ?? '',
            'members' => $members,
            'details' => count($files).' file dokumentasi',

            'files' => $files,
            'detail_url' => null,
            'download_archive_url' => $files !== []
                ? route('team-reports.report-download', [$type, $report->id])
                : null,
        ];
    }
}
