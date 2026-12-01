<?php

namespace App\Http\Controllers;

use App\Models\PicTeamNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PicTeamNoteController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizePic($request);

        $rows = PicTeamNote::query()
            ->where('created_by', $request->user()->id)
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate(50)
            ->through(fn (PicTeamNote $note): array => [
                'id' => (int) $note->id,
                'event_date' => $note->event_date->toDateString(),
                'venue_name' => $note->venue_name,
                'member_names' => $note->member_names,
                'remark' => $note->remark,
            ]);

        return Inertia::render('PicTeamNotes/Index', [
            'rows' => $rows,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizePic($request);

        PicTeamNote::create([
            ...$this->validatedData($request),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Catatan PIC berhasil ditambahkan.');
    }

    public function update(Request $request, PicTeamNote $picTeamNote): RedirectResponse
    {
        $this->authorizePic($request);
        $this->authorizeOwner($request, $picTeamNote);

        $picTeamNote->update($this->validatedData($request));

        return back()->with('success', 'Catatan PIC berhasil diperbarui.');
    }

    public function destroy(Request $request, PicTeamNote $picTeamNote): RedirectResponse
    {
        $this->authorizePic($request);
        $this->authorizeOwner($request, $picTeamNote);

        $picTeamNote->delete();

        return back()->with('success', 'Catatan PIC berhasil dihapus.');
    }

    /** @return array{event_date: string, venue_name: string, member_names: string, remark?: ?string} */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'event_date' => ['required', 'date'],
            'venue_name' => ['required', 'string', 'max:255'],
            'member_names' => ['required', 'string', 'max:5000'],
            'remark' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function authorizePic(Request $request): void
    {
        abort_unless(
            $request->user()->hasPermission('pic_team_notes.manage')
                || $request->user()->hasPermission('team_schedules.assign_members')
                || $request->user()->hasFullAccess(),
            403,
        );
    }

    private function authorizeOwner(Request $request, PicTeamNote $picTeamNote): void
    {
        abort_unless((int) $picTeamNote->created_by === (int) $request->user()->id, 404);
    }
}
