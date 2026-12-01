<?php

namespace App\Http\Controllers;

use App\Models\KitchenDocumentation;
use App\Models\KitchenDocumentationPhoto;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class KitchenDocumentationController extends Controller
{
    public function washing(): Response
    {
        return $this->indexForType(KitchenDocumentation::TYPE_WASHING);
    }

    public function cooking(): Response
    {
        return $this->indexForType(KitchenDocumentation::TYPE_COOKING);
    }

    private function indexForType(string $type): Response
    {
        $title = $type === KitchenDocumentation::TYPE_WASHING ? 'Laporan Cuci Peralatan' : 'Laporan Masak';
        $reports = KitchenDocumentation::query()
            ->with(['user:id,name', 'photos' => fn ($query) => $query->orderBy('id')])
            ->where('type', $type)
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (KitchenDocumentation $report): array => [
                'id' => (int) $report->id,
                'uploaded_at' => $report->created_at?->toIso8601String(),
                'uploader' => $report->user?->name ?? 'Pengguna tidak diketahui',
                'photos' => $report->photos->map(fn (KitchenDocumentationPhoto $photo): array => [
                    'id' => (int) $photo->id,
                    'url' => route('kitchen.documentation.photo', $photo),
                    'caption' => $photo->caption,
                    'original_name' => $photo->original_name,
                ])->values(),
            ]);

        return Inertia::render('Kitchen/Documentation', [
            'type' => $type,
            'title' => $title,
            'reports' => $reports,
        ]);
    }

    public function storeWashing(Request $request): RedirectResponse
    {
        return $this->storeForType($request, KitchenDocumentation::TYPE_WASHING);
    }

    public function storeCooking(Request $request): RedirectResponse
    {
        return $this->storeForType($request, KitchenDocumentation::TYPE_COOKING);
    }

    private function storeForType(Request $request, string $type): RedirectResponse
    {
        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:20'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'captions' => ['nullable', 'array', 'max:20'],
            'captions.*' => ['nullable', 'string', 'max:500'],
        ]);

        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $data, $type, &$storedPaths): void {
                $report = KitchenDocumentation::create([
                    'type' => $type,
                    'user_id' => $request->user()->id,
                ]);

                foreach ($data['photos'] as $index => $file) {
                    $path = $file->store("kitchen/documentation/{$type}", 'local');

                    if ($path === false) {
                        throw ValidationException::withMessages([
                            'photos' => 'Foto gagal disimpan. Silakan coba unggah kembali.',
                        ]);
                    }

                    $storedPaths[] = $path;
                    $caption = trim((string) ($data['captions'][$index] ?? ''));

                    $report->photos()->create([
                        'path' => $path,
                        'caption' => $caption !== '' ? $caption : null,
                        'mime' => $file->getMimeType() ?: null,
                        'size' => (int) ($file->getSize() ?: 0),
                        'original_name' => $file->getClientOriginalName(),
                    ]);
                }

                AuditLogger::log('CREATE_KITCHEN_DOCUMENTATION', 'kitchen', $report, null, [
                    'type' => $type,
                    'photo_count' => count($data['photos']),
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return back()->with('success', 'Dokumentasi berhasil diunggah.');
    }

    public function photo(KitchenDocumentationPhoto $photo): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, null, [
            'Content-Disposition' => 'inline',
        ]);
    }

    public function replacePhoto(Request $request, KitchenDocumentationPhoto $photo): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $documentation = $photo->documentation()->firstOrFail();
        $file = $data['file'];
        $path = $file->store("kitchen/documentation/{$documentation->type}", 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'file' => 'Foto gagal disimpan. Silakan coba unggah kembali.',
            ]);
        }

        $oldPath = $photo->path;

        try {
            DB::transaction(function () use ($photo, $file, $path): void {
                $old = $photo->only(['original_name', 'path']);
                $photo->update([
                    'path' => $path,
                    'mime' => $file->getMimeType() ?: null,
                    'size' => (int) ($file->getSize() ?: 0),
                    'original_name' => $file->getClientOriginalName(),
                ]);

                AuditLogger::log('REPLACE_KITCHEN_DOCUMENTATION_PHOTO', 'kitchen', $photo, $old, [
                    'original_name' => $photo->original_name,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        Storage::disk('local')->delete($oldPath);

        return back()->with('success', 'Foto dokumentasi berhasil diganti.');
    }

    public function destroyPhoto(KitchenDocumentationPhoto $photo): RedirectResponse
    {
        $documentation = $photo->documentation()->firstOrFail();
        $path = $photo->path;

        DB::transaction(function () use ($photo, $documentation): void {
            AuditLogger::log('DELETE_KITCHEN_DOCUMENTATION_PHOTO', 'kitchen', $photo, [
                'original_name' => $photo->original_name,
            ], null);
            $photo->delete();

            if (! $documentation->photos()->exists()) {
                $documentation->delete();
            }
        });

        Storage::disk('local')->delete($path);

        return back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }
}
