<?php

namespace App\Http\Controllers;

use App\Models\Fjp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KitchenScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $tomorrow = today()->addDay();
        $date = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ])['date'] ?? $tomorrow->toDateString();

        $fjps = Fjp::query()
            ->with(['brand:id,name', 'venue:id,name,address,city,province'])
            ->whereDate('event_date', $date)
            ->whereIn('status', [Fjp::STATUS_CONFIRM, 'approved'])
            ->orderBy('start_time')
            ->orderBy('id')
            ->get()
            ->map(fn (Fjp $fjp): array => [
                'id' => (int) $fjp->id,
                'number' => $fjp->fjp_number,
                'type' => $fjp->is_non_regular ? 'Non Reguler' : 'Reguler',
                'venue_name' => $fjp->is_non_regular
                    ? $fjp->event_name
                    : ($fjp->venue?->name ?? $fjp->school_name ?? $fjp->event_name),
                'address' => $fjp->address ?: $fjp->venue?->address,
                'city' => $fjp->city ?: $fjp->venue?->city,
                'province' => $fjp->province ?: $fjp->venue?->province,
                'brand' => $fjp->brand?->name,
                'event_date' => $fjp->event_date?->toDateString(),
                'start_time' => $fjp->start_time ? substr((string) $fjp->start_time, 0, 5) : null,
                'student_count' => $fjp->jumlah_siswa_sekolah ?? $fjp->jumlah_siswa_dapodik,
                'cups' => $fjp->sampling_target,
                'needs' => $fjp->needs ?: $fjp->notes,
                'jug_required' => (bool) $fjp->jug_required,
                'team' => $fjp->team_group_label,
            ])
            ->values();

        return Inertia::render('Kitchen/Schedule', [
            'date' => $date,
            'tomorrow' => $tomorrow->toDateString(),
            'fjps' => $fjps,
        ]);
    }
}
