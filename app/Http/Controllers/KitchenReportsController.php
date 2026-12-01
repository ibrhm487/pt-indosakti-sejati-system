<?php

namespace App\Http\Controllers;

use App\Models\KitchenDocumentationPhoto;
use App\Models\KitchenEquipment;
use App\Models\KitchenReportMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class KitchenReportsController extends Controller
{
    private const PHOTO_GROUP_TITLES = [
        'washing' => 'Laporan Cuci Peralatan',
        'cooking' => 'Laporan Masak',
        'ready' => 'Laporan JUG Siap',
        'other' => 'Laporan Kitchen Lainnya',
    ];

    public function index(Request $request): Response
    {
        $date = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ])['date'] ?? today()->toDateString();

        $photos = $this->photosForDate($date);
        $groups = collect(self::PHOTO_GROUP_TITLES)
            ->map(fn (string $title, string $key): array => [
                'key' => $key,
                'title' => $title,
                'photos' => $photos
                    ->where('group', $key)
                    ->map(fn (array $photo): array => [
                        'id' => $photo['id'],
                        'source' => $photo['source'],
                        'report_name' => $photo['report_name'],
                        'type' => $photo['type'],
                        'caption' => $photo['caption'],
                        'original_name' => $photo['original_name'],
                        'uploader' => $photo['uploader'],
                        'uploaded_at' => $photo['uploaded_at'],
                        'preview_url' => $photo['preview_url'],
                        'download_url' => $photo['download_url'],
                    ])->values(),
                'download_url' => route('kitchen-reports.download', [
                    'date' => $date,
                    'type' => $key,
                ]),
            ])
            ->filter(fn (array $group): bool => in_array($group['key'], ['washing', 'cooking'], true)
                || $group['photos']->isNotEmpty())
            ->values();

        return Inertia::render('Kitchen/Reports', [
            'date' => $date,
            'groups' => $groups,
            'equipment' => KitchenEquipment::query()
                ->with(['movements.user:id,name'])
                ->orderBy('name')
                ->get(['id', 'name', 'quantity', 'condition', 'location'])
                ->map(fn (KitchenEquipment $item): array => [
                    'id' => (int) $item->id,
                    'name' => $item->name,
                    'quantity' => (int) $item->quantity,
                    'condition' => $item->condition,
                    'location' => $item->location,
                    'movements' => $item->movements
                        ->sortByDesc('occurred_at')
                        ->map(fn ($movement): array => [
                            'id' => (int) $movement->id,
                            'equipment_name' => $movement->equipment_name,
                            'type' => $movement->type,
                            'quantity_before' => $movement->quantity_before,
                            'quantity_after' => $movement->quantity_after,
                            'condition_before' => $movement->condition_before,
                            'condition_after' => $movement->condition_after,
                            'from_location' => $movement->from_location,
                            'to_location' => $movement->to_location,
                            'notes' => $movement->notes,
                            'occurred_at' => $movement->occurred_at?->toIso8601String(),
                            'user' => $movement->user?->name ?? 'Pengguna tidak diketahui',
                        ])->values(),
                ]),
        ]);
    }

    public function previewDocumentationPhoto(KitchenDocumentationPhoto $photo): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, $photo->original_name, [
            'Content-Disposition' => 'inline',
        ]);
    }

    public function downloadDocumentationPhoto(KitchenDocumentationPhoto $photo): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->download($photo->path, $photo->original_name);
    }

    public function previewKitchenReportMedia(KitchenReportMedia $media): StreamedResponse
    {
        $disk = $this->diskFor($media->path);
        abort_unless(Storage::disk($disk)->exists($media->path), 404);

        return Storage::disk($disk)->response($media->path, $media->original_name, [
            'Content-Disposition' => 'inline',
        ]);
    }

    public function downloadKitchenReportMedia(KitchenReportMedia $media): StreamedResponse
    {
        $disk = $this->diskFor($media->path);
        abort_unless(Storage::disk($disk)->exists($media->path), 404);

        return Storage::disk($disk)->download($media->path, $media->original_name);
    }

    public function download(Request $request): BinaryFileResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', 'in:'.implode(',', array_keys(self::PHOTO_GROUP_TITLES))],
        ]);
        $date = $data['date'];
        $type = $data['type'];
        $photos = $this->photosForDate($date)->where('group', $type)->values();

        abort_if($photos->isEmpty(), 404, 'Belum ada foto untuk kategori laporan dan tanggal tersebut.');

        $archivePath = tempnam(sys_get_temp_dir(), 'kitchen-reports-');

        if ($archivePath === false) {
            throw new RuntimeException('Unable to create a temporary kitchen report archive.');
        }

        $archive = new ZipArchive;

        if ($archive->open($archivePath, ZipArchive::OVERWRITE) !== true) {
            unlink($archivePath);
            throw new RuntimeException('Unable to open the kitchen report archive.');
        }

        try {
            foreach ($photos as $photo) {
                abort_unless(Storage::disk($photo['disk'])->exists($photo['path']), 404);

                $originalName = basename(str_replace('\\', '/', $photo['original_name']));
                $folder = Str::slug($photo['report_name']) ?: 'laporan-kitchen';
                $entryName = "{$folder}/{$photo['source']}-{$photo['id']}-{$originalName}";

                if (! $archive->addFile(Storage::disk($photo['disk'])->path($photo['path']), $entryName)) {
                    throw new RuntimeException('Unable to add a kitchen report photo to the archive.');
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
            throw new RuntimeException('Unable to finish the kitchen report archive.');
        }

        $fileDate = Carbon::parse($date)->format('d-m-Y');

        return response()
            ->download($archivePath, self::PHOTO_GROUP_TITLES[$type]." {$fileDate}.zip", ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return Collection<int, array{
     *     id: int,
     *     source: string,
     *     group: string,
     *     report_name: string,
     *     type: string,
     *     caption: ?string,
     *     original_name: string,
     *     uploader: string,
     *     uploaded_at: ?string,
     *     preview_url: string,
     *     download_url: string,
     *     disk: string,
     *     path: string
     * }>
     */
    private function photosForDate(string $date): Collection
    {
        $documentationPhotos = KitchenDocumentationPhoto::query()
            ->with(['documentation.user:id,name'])
            ->whereHas('documentation', fn ($query) => $query->whereDate('created_at', $date))
            ->orderByDesc('created_at')
            ->get()
            ->map(function (KitchenDocumentationPhoto $photo): array {
                $documentation = $photo->documentation;
                $group = $documentation?->type === 'washing' ? 'washing' : 'cooking';
                $type = $group === 'washing' ? 'Cuci Peralatan' : 'Masak';

                return [
                    'id' => (int) $photo->id,
                    'source' => 'documentation',
                    'group' => $group,
                    'report_name' => self::PHOTO_GROUP_TITLES[$group],
                    'type' => $type,
                    'caption' => $photo->caption,
                    'original_name' => $photo->original_name,
                    'uploader' => $documentation?->user?->name ?? 'Pengguna tidak diketahui',
                    'uploaded_at' => $photo->created_at?->toIso8601String(),
                    'preview_url' => route('kitchen-reports.documentation-photo.preview', $photo),
                    'download_url' => route('kitchen-reports.documentation-photo.download', $photo),
                    'disk' => 'local',
                    'path' => $photo->path,
                ];
            });

        $workflowPhotos = KitchenReportMedia::query()
            ->with(['kitchenReport.preparer:id,name'])
            ->whereDate('created_at', $date)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (KitchenReportMedia $media): array {
                $report = $media->kitchenReport;
                $group = match ($media->type) {
                    KitchenReportMedia::TYPE_WASHING => 'washing',
                    KitchenReportMedia::TYPE_COOKING => 'cooking',
                    KitchenReportMedia::TYPE_READY => 'ready',
                    default => 'other',
                };
                $type = match ($group) {
                    'washing' => 'Cuci Peralatan',
                    'cooking' => 'Masak',
                    'ready' => 'JUG Siap',
                    default => 'Lainnya',
                };

                return [
                    'id' => (int) $media->id,
                    'source' => 'workflow',
                    'group' => $group,
                    'report_name' => self::PHOTO_GROUP_TITLES[$group].' #'.($report?->id ?? $media->kitchen_report_id),
                    'type' => $type,
                    'caption' => null,
                    'original_name' => $media->original_name,
                    'uploader' => $report?->preparer?->name ?? 'Pengguna tidak diketahui',
                    'uploaded_at' => $media->created_at?->toIso8601String(),
                    'preview_url' => route('kitchen-reports.report-media.preview', $media),
                    'download_url' => route('kitchen-reports.report-media.download', $media),
                    'disk' => $this->diskFor($media->path),
                    'path' => $media->path,
                ];
            });

        return $documentationPhotos
            ->concat($workflowPhotos)
            ->sortByDesc('uploaded_at')
            ->values();
    }

    private function diskFor(string $path): string
    {
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return 'local';
    }
}
