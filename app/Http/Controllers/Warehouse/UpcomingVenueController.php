<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\Fjp;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class UpcomingVenueController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'event_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $eventDate = $filters['event_date'] ?? today()->addDay()->toDateString();

        $groupedVenues = Fjp::query()
            ->with(['brand:id,name', 'venue:id,name,address,city'])
            ->where('status', Fjp::STATUS_CONFIRM)
            ->whereDate('event_date', $eventDate)
            ->orderBy('start_time')
            ->orderBy('event_name')
            ->get([
                'id',
                'fjp_number',
                'event_name',
                'school_name',
                'brand_id',
                'venue_id',
                'event_date',
                'start_time',
                'end_time',
                'address',
                'city',
                'team_group_id',
                'team_group_label',
                'is_non_regular',
            ])
            ->groupBy(fn (Fjp $fjp): string => $fjp->team_group_id === null
                ? 'fjp:'.$fjp->id
                : implode('|', [
                    $fjp->event_date?->toDateString() ?? 'no-date',
                    $fjp->brand_id ?? 'no-brand',
                    $fjp->is_non_regular ? 'non-regular' : 'regular',
                    'team:'.$fjp->team_group_id,
                ]))
            ->map(function (Collection $fjps): array {
                $first = $fjps->first();

                return [
                    'id' => (int) $first->id,
                    'team_group_label' => $first->team_group_label,
                    'type' => $first->is_non_regular ? 'Non-reguler' : 'Reguler',
                    'brand' => $first->brand?->name,
                    'event_date' => $first->event_date?->toDateString(),
                    'venues' => $fjps->map(fn (Fjp $fjp): array => [
                        'id' => (int) $fjp->id,
                        'fjp_number' => $fjp->fjp_number,
                        'venue_name' => $fjp->venue?->name
                            ?? ($fjp->is_non_regular ? $fjp->event_name : ($fjp->school_name ?: $fjp->event_name)),
                        'start_time' => $fjp->start_time !== null
                            ? substr((string) $fjp->start_time, 0, 5)
                            : null,
                        'end_time' => $fjp->end_time !== null
                            ? substr((string) $fjp->end_time, 0, 5)
                            : null,
                        'address' => $fjp->address ?: $fjp->venue?->address,
                        'city' => $fjp->city ?: $fjp->venue?->city,
                    ])->values()->all(),
                ];
            })
            ->values();

        $perPage = 50;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $venues = new LengthAwarePaginator(
            $groupedVenues->forPage($currentPage, $perPage)->values(),
            $groupedVenues->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ],
        );

        return Inertia::render('Warehouse/UpcomingVenues/Index', [
            'venues' => $venues,
            'filters' => ['event_date' => $eventDate],
            'canCreateMrv' => $request->user()->hasPermission('warehouse.request'),
        ]);
    }
}
