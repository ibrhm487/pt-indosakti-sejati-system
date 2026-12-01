<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentReport;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentReportController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isReviewer = $this->canReview($user);

        abort_unless(
            $isReviewer || ($user->activeRoleSlug() === 'team' && $user->hasPermission('document_reports.view')),
            403,
        );

        $query = DocumentReport::query()
            ->with(['user:id,name', 'documents' => fn ($documents) => $documents->orderBy('id'), 'members'])
            ->latest();

        if (! $isReviewer) {
            $query->where('user_id', $user->id);
        }

        return Inertia::render('DocumentReports/Index', [
            'isReviewer' => $isReviewer,
            'canUpload' => ! $isReviewer
                && $user->activeRoleSlug() === 'team'
                && $user->hasPermission('document_reports.create'),
            'reports' => $query->paginate(15)->withQueryString()->through(function (DocumentReport $report): array {
                $video = $report->documents->firstWhere('category', 'video');

                return [
                    'id' => (int) $report->id,
                    'venue_name' => $report->venue_name,
                    'uploaded_at' => $report->created_at?->toIso8601String(),
                    'uploader_name' => $report->user?->name ?? 'Pengguna tidak diketahui',
                    'members' => $report->members->map(fn ($member): array => [
                        'id' => (int) $member->id,
                        'name' => $member->name,
                        'position' => $member->position,
                    ])->values(),
                    'photos' => $report->documents
                        ->where('category', 'photo')
                        ->map(fn (Document $document): array => $this->mediaData($report, $document))
                        ->values(),
                    'video' => $video ? $this->mediaData($report, $video) : null,
                ];
            }),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->activeRoleSlug() === 'team' && $user->hasPermission('document_reports.create'),
            403,
        );

        $data = $request->validate([
            'venue_name' => ['required', 'string', 'max:255'],
            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.position' => ['required', 'string', Rule::in(['TL', 'SPG', 'CREW'])],
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,webm', 'max:102400'],
        ]);

        $files = collect($data['photos'])->values();
        if ($request->file('video')) {
            $files->push($request->file('video'));
        }

        $storedPaths = [];

        try {
            $report = DB::transaction(function () use ($user, $data, $files, &$storedPaths): DocumentReport {
                $report = DocumentReport::create([
                    'user_id' => $user->id,
                    'venue_name' => trim($data['venue_name']),
                ]);

                $report->members()->createMany(collect($data['members'])->map(fn (array $member): array => [
                    'name' => trim($member['name']),
                    'position' => $member['position'],
                ])->all());

                foreach ($files as $index => $file) {
                    $isVideo = $index >= count($data['photos']);
                    $path = $file->store("document-reports/{$report->id}", 'local');

                    if ($path === false) {
                        throw ValidationException::withMessages([
                            $isVideo ? 'video' : 'photos' => 'File gagal disimpan. Silakan coba unggah kembali.',
                        ]);
                    }

                    $storedPaths[] = $path;
                    $document = $report->documents()->create([
                        'category' => $isVideo ? 'video' : 'photo',
                        'original_name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime' => $file->getMimeType(),
                        'size' => $file->getSize() ?: 0,
                        'uploaded_by' => $user->id,
                    ]);

                    AuditLogger::log(
                        'UPLOAD_DOCUMENT_REPORT_MEDIA',
                        'document_reports',
                        $document,
                        null,
                        ['venue_name' => $report->venue_name, 'name' => $document->original_name],
                    );
                }

                AuditLogger::log('CREATE_DOCUMENT_REPORT', 'document_reports', $report, null, [
                    'venue_name' => $report->venue_name,
                    'photo_count' => count($data['photos']),
                    'member_count' => count($data['members']),
                    'has_video' => $files->count() > count($data['photos']),
                ]);

                return $report;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return back()->with('success', 'Laporan dokumen berhasil diunggah.');
    }

    public function update(Request $request, DocumentReport $report): RedirectResponse
    {
        $this->authorizeReportManagement($request, $report);
        $data = $request->validate([
            'venue_name' => ['required', 'string', 'max:255'],
            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.position' => ['required', 'string', Rule::in(['TL', 'SPG', 'CREW'])],
        ]);

        DB::transaction(function () use ($report, $data): void {
            $report->update(['venue_name' => trim($data['venue_name'])]);
            $report->members()->delete();
            $report->members()->createMany(collect($data['members'])->map(fn (array $member): array => [
                'name' => trim($member['name']),
                'position' => $member['position'],
            ])->all());

            AuditLogger::log('UPDATE_DOCUMENT_REPORT', 'document_reports', $report, null, [
                'venue_name' => $report->venue_name,
                'member_count' => count($data['members']),
            ]);
        });

        return back()->with('success', 'Laporan dokumen berhasil diperbarui.');
    }

    public function storePhotos(Request $request, DocumentReport $report): RedirectResponse
    {
        $this->authorizeReportManagement($request, $report);
        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $report, $data, &$storedPaths): void {
                foreach ($data['photos'] as $file) {
                    $path = $file->store("document-reports/{$report->id}", 'local');
                    if ($path === false) {
                        throw ValidationException::withMessages([
                            'photos' => 'File gagal disimpan. Silakan coba unggah kembali.',
                        ]);
                    }

                    $storedPaths[] = $path;
                    $document = $report->documents()->create([
                        'category' => 'photo',
                        'original_name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime' => $file->getMimeType(),
                        'size' => $file->getSize() ?: 0,
                        'uploaded_by' => $request->user()->id,
                    ]);

                    AuditLogger::log('UPLOAD_DOCUMENT_REPORT_MEDIA', 'document_reports', $document, null, [
                        'venue_name' => $report->venue_name,
                        'name' => $document->original_name,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return back()->with('success', 'Foto berhasil ditambahkan ke laporan dokumen.');
    }

    public function destroyPhoto(Request $request, DocumentReport $report, Document $document): RedirectResponse
    {
        $this->authorizeReportManagement($request, $report);
        abort_unless(
            $document->category === 'photo'
                && $document->documentable_type === $report->getMorphClass()
                && (int) $document->documentable_id === (int) $report->id,
            404,
        );

        $path = $document->path;
        DB::transaction(function () use ($document): void {
            AuditLogger::log('DELETE_DOCUMENT_REPORT_MEDIA', 'document_reports', $document, [
                'name' => $document->original_name,
            ], null);
            $document->delete();
        });
        Storage::disk('local')->delete($path);

        return back()->with('success', 'Foto berhasil dihapus dari laporan dokumen.');
    }

    public function preview(Request $request, DocumentReport $report, Document $document): StreamedResponse
    {
        $this->authorizeReportAccess($request, $report);
        abort_unless((int) $document->documentable_id === (int) $report->id
            && $document->documentable_type === $report->getMorphClass(), 404);

        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response(
            $document->path,
            $document->original_name,
            ['Content-Type' => $document->mime ?? 'application/octet-stream'],
            'inline',
        );
    }

    public function replaceDocument(Request $request, DocumentReport $report, Document $document): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeReportManagement($request, $report);
        abort_unless((int) $document->documentable_id === (int) $report->id
            && $document->documentable_type === $report->getMorphClass(), 404);

        $rules = $document->category === 'photo'
            ? ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240']
            : ['required', 'file', 'mimes:mp4,mov,webm', 'max:102400'];
        $data = $request->validate(['file' => $rules]);
        /** @var UploadedFile $file */
        $file = $data['file'];
        $path = $file->store("document-reports/{$report->id}", 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'File gagal disimpan. Silakan coba unggah kembali.']);
        }

        $oldPath = $document->path;
        try {
            DB::transaction(function () use ($document, $file, $path, $user): void {
                $document->update([
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize() ?: 0,
                    'uploaded_by' => $user->id,
                ]);
                AuditLogger::log('REPLACE_DOCUMENT_REPORT_MEDIA', 'document_reports', $document, null, [
                    'name' => $document->original_name,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        Storage::disk('local')->delete($oldPath);

        return back()->with('success', 'Dokumen laporan berhasil diganti.');
    }

    /** @return array{id: int, name: string, category: string, mime: ?string, preview_url: string} */
    private function mediaData(DocumentReport $report, Document $document): array
    {
        return [
            'id' => (int) $document->id,
            'name' => $document->original_name,
            'category' => $document->category,
            'mime' => $document->mime,
            'preview_url' => route('document-reports.documents.preview', [$report, $document]),
        ];
    }

    private function canReview(User $user): bool
    {
        return $user->hasFullAccess()
            || ($user->activeRoleSlug() === 'admin_event' && $user->hasPermission('document_reports.review'));
    }

    private function authorizeReportAccess(Request $request, DocumentReport $report): void
    {
        $user = $request->user();
        abort_unless(
            $this->canReview($user)
                || ($user->activeRoleSlug() === 'team'
                    && $user->hasPermission('document_reports.view')
                    && (int) $report->user_id === (int) $user->id),
            403,
        );
    }

    private function authorizeReportManagement(Request $request, DocumentReport $report): void
    {
        $user = $request->user();
        abort_unless(
            $user->activeRoleSlug() === 'team'
                && $user->hasPermission('document_reports.create')
                && (int) $report->user_id === (int) $user->id,
            403,
        );
    }
}
