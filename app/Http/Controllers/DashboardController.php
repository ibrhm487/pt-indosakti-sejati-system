<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\KitchenStatus;
use App\Enums\MrvStatus;
use App\Enums\ReportStatus;
use App\Models\Brand;
use App\Models\Event;
use App\Models\EventReport;
use App\Models\Fjp;
use App\Models\KitchenRequest;
use App\Models\PermitRequest;
use App\Models\Product;
use App\Models\QuarterlyTarget;
use App\Models\QuarterlyTargetRule;
use App\Models\StockRequest;
use App\Models\User;
use App\Services\QuarterlyTargetMetrics;
use App\Support\BrandContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, QuarterlyTargetMetrics $quarterlyTargetMetrics): Response
    {
        $user = $request->user();
        $role = $user->activeRoleSlug();

        $brandId = BrandContext::resolve($request);
        $dateFrom = $request->string('date_from')->toString() ?: null;
        $dateTo = $request->string('date_to')->toString() ?: null;

        return Inertia::render('Dashboard', [
            'role' => $role,
            'fjpBasedStats' => $user->hasPermission('fjp.view'),
            'filters' => [
                'brand_id' => $brandId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'brands' => Brand::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'stats' => $this->statsForRole($user, $role, $brandId, $dateFrom, $dateTo),
            'quarterly' => $this->quarterlyTargets($brandId, $quarterlyTargetMetrics),
            'picAssignedRegularFjpGroups' => $role === 'team'
                ? $this->picAssignedRegularFjpGroups($user, $brandId, $dateFrom, $dateTo)
                : [],
            'trend' => $this->monthlyTrend($user, $role, $brandId),
            // FJP student figures are scoped by fjp.view; roles without that
            // permission do not receive the comparison.
            'schoolComparison' => $user->hasPermission('fjp.view') ? $this->schoolComparison($brandId) : [],
        ]);
    }

    /** Indonesian short month labels (app locale stays English). */
    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * Show the same source used by the role's event KPI cards over six months.
     */
    private function monthlyTrend(User $user, ?string $role, ?int $brandId = null): array
    {
        $usesFjp = $user->hasPermission('fjp.view');
        $query = $usesFjp ? Fjp::query() : Event::query();

        if ($role === 'team') {
            $query->whereHas('teamMembers', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        $scheduledRecords = (clone $query)
            ->whereDate('event_date', '>=', now()->subMonths(5)->startOfMonth())
            ->whereNotIn(
                'status',
                $usesFjp
                    ? [Fjp::STATUS_CANCEL, 'rejected', 'cancelled']
                    : [EventStatus::CANCELLED],
            )
            ->get(['event_date', 'status']);
        $completedStatus = $usesFjp ? Fjp::STATUS_DONE : EventStatus::COMPLETED;

        return collect(range(5, 0))
            ->map(fn ($i) => now()->subMonths($i))
            ->map(function ($month) use ($scheduledRecords, $completedStatus) {
                $inMonth = $scheduledRecords->filter(
                    fn ($event) => $event->event_date?->isSameMonth($month) ?? false,
                );

                return [
                    'month' => self::MONTH_LABELS[(int) $month->format('n')].' '.$month->format('y'),
                    'total' => $inMonth->count(),
                    'completed' => $inMonth->filter(
                        fn ($event) => $event->status === $completedStatus,
                    )->count(),
                ];
            })
            ->values()
            ->all();
    }

    private function statsForRole(User $user, ?string $role, ?int $brandId = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $eventQuery = Event::query();
        $reportQuery = EventReport::query();

        if ($role === 'pic') {
            $eventQuery->where('pic_id', $user->id);
        } elseif ($role === 'team') {
            $eventQuery->whereHas('teamMembers', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($brandId) {
            $eventQuery->where('brand_id', $brandId);
        }

        if ($dateFrom) {
            $eventQuery->whereDate('event_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $eventQuery->whereDate('event_date', '<=', $dateTo);
        }

        // Event reports inherit the same ownership scope as their events, and
        // follow the dashboard period/brand filters so counters stay consistent.
        if (in_array($role, ['pic', 'team'], true) || $brandId || $dateFrom || $dateTo) {
            $reportQuery->whereIn('event_id', (clone $eventQuery)->select('events.id'));
        }

        $reportStats = $user->hasPermission('reports.view')
            ? [
                'pending_reports' => (clone $reportQuery)->where('status', ReportStatus::SUBMITTED)->count(),
                'events_revision' => (clone $reportQuery)->where('status', ReportStatus::REVISION)->count(),
            ]
            : [];

        $base = $user->hasPermission('fjp.view')
            ? array_merge(
                $this->fjpDashboardStats($brandId, $dateFrom, $dateTo),
                $reportStats,
            )
            : array_merge([
                'total_events' => (clone $eventQuery)->count(),
                'active_events' => (clone $eventQuery)->whereIn('status', [EventStatus::READY, EventStatus::ONGOING])->count(),
                'upcoming_events' => (clone $eventQuery)
                    ->whereDate('event_date', '>=', now())
                    ->whereNotIn('status', [EventStatus::CANCELLED, EventStatus::COMPLETED])
                    ->count(),
                'completed_events' => (clone $eventQuery)->where('status', EventStatus::COMPLETED)->count(),
            ], $reportStats);

        $roleStats = match ($role) {
            // Team and Admin per Event only receive the scoped event/report
            // summary above; cross-module counters (permits, MRV, kitchen) are
            // outside their permissions (§6: dashboard follows scope).
            'team', 'admin_event' => [],
            'warehouse' => [
                ...$this->warehouseStats(),
                'pending_requests' => StockRequest::query()->where('status', MrvStatus::PENDING)->count(),
            ],
            'kitchen' => [
                'pending' => KitchenRequest::query()->where('status', KitchenStatus::PENDING)->count(),
                'kitchen_confirmed' => KitchenRequest::query()->where('status', KitchenStatus::CONFIRMED)->count(),
                'preparing' => KitchenRequest::query()->where('status', KitchenStatus::PREPARING)->count(),
                'ready' => KitchenRequest::query()->where('status', KitchenStatus::READY)->count(),
                'dispatched' => KitchenRequest::query()->where('status', KitchenStatus::DISPATCHED)->count(),
            ],
            'permitter' => [
                'pending_permits' => PermitRequest::query()->whereIn('status', ['submitted', 'pending'])->count(),
                'approved_permits' => PermitRequest::query()->where('status', 'approved')->count(),
                'draft_fjp' => Fjp::query()->where('permit_status', 'draft')->count(),
            ],
            default => [
                'pending_permits' => PermitRequest::query()->whereIn('status', ['submitted', 'pending'])->count(),
                'mrv_pending' => StockRequest::query()->where('status', MrvStatus::PENDING)->count(),
                'kitchen_pending' => KitchenRequest::query()->whereIn('status', ['pending', 'preparing'])->count(),
            ],
        };

        if (! $user->hasPermission('permits.view')) {
            unset($roleStats['pending_permits'], $roleStats['approved_permits']);
        }

        return array_merge($base, $roleStats);
    }

    /**
     * Keep warehouse summary counts identical to the inventory list's stockStatus rules.
     *
     * @return array{total_sku: int, low_stock: int, out_of_stock: int}
     */
    private function warehouseStats(): array
    {
        $products = Product::query()
            ->with('inventory')
            ->get(['id', 'minimum_stock']);

        return [
            'total_sku' => $products->count(),
            'low_stock' => $products->count(
                fn (Product $product): bool => $product->stockStatus() === 'low_stock',
            ),
            'out_of_stock' => $products->count(
                fn (Product $product): bool => $product->stockStatus() === 'out_of_stock',
            ),
        ];
    }

    private function fjpDashboardStats(?int $brandId, ?string $dateFrom, ?string $dateTo): array
    {
        $query = Fjp::query();

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        if ($dateFrom) {
            $query->whereDate('event_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('event_date', '<=', $dateTo);
        }

        $planStatuses = [Fjp::STATUS_PLAN, 'draft', 'submitted', 'pending'];
        $confirmStatuses = [Fjp::STATUS_CONFIRM, 'approved'];
        $upcomingStatuses = [
            ...$planStatuses,
            ...$confirmStatuses,
            Fjp::STATUS_RESCHEDULE,
        ];

        $counts = (clone $query)
            ->selectRaw('COUNT(*) as total_events')
            ->selectRaw(
                'COUNT(CASE WHEN status IN (?, ?) THEN 1 END) as active_events',
                $confirmStatuses,
            )
            ->selectRaw(
                'COUNT(CASE WHEN event_date >= ? AND status IN (?, ?, ?, ?, ?, ?, ?) THEN 1 END) as upcoming_events',
                [today()->toDateString(), ...$upcomingStatuses],
            )
            ->selectRaw(
                'COUNT(CASE WHEN status = ? THEN 1 END) as completed_events',
                [Fjp::STATUS_DONE],
            )
            ->selectRaw(
                'COUNT(CASE WHEN status IN (?, ?, ?, ?) THEN 1 END) as fjp_plan',
                $planStatuses,
            )
            ->first();

        $teamPending = (clone $query)
            ->where('is_non_regular', false)
            ->whereIn('status', $confirmStatuses)
            ->where(function (Builder $query): void {
                $query->whereNull('pic_team_leader_name')
                    ->orWhereRaw("TRIM(pic_team_leader_name) = ''")
                    ->orWhereNull('pic_spg_name')
                    ->orWhereRaw("TRIM(pic_spg_name) = ''");
            })
            ->count();

        return [
            'total_events' => (int) $counts->total_events,
            'active_events' => (int) $counts->active_events,
            'upcoming_events' => (int) $counts->upcoming_events,
            'completed_events' => (int) $counts->completed_events,
            'fjp_plan' => (int) $counts->fjp_plan,
            'fjp_team_pending' => $teamPending,
        ];
    }

    private function quarterlyTargets(?int $brandId, QuarterlyTargetMetrics $metrics): array
    {
        $year = now()->year;
        $allBrands = DB::table('brands')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'quarterly_target_cups']);
        $brands = $brandId
            ? $allBrands->where('id', $brandId)->values()
            : $allBrands;
        $allBrandIds = $allBrands->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $brandIds = $brands->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $startMonthsByBrand = $metrics->startMonthsByBrand($year, $allBrandIds);
        $manualRulesByBrand = $metrics->rulesByBrandYear($year, $allBrandIds);
        $manualRangesByBrand = [];
        $legacyQuartersByBrand = [];
        $activeRulesByBrand = [];

        foreach ($allBrands as $brand) {
            $brandId = (int) $brand->id;
            $brandRules = $manualRulesByBrand->get($brandId, collect());

            if ($brandRules->isNotEmpty()) {
                $activeRule = $brandRules->first(
                    fn (QuarterlyTargetRule $rule): bool => $rule->start_date->toDateString() <= today()->toDateString()
                        && $rule->end_date->toDateString() >= today()->toDateString(),
                );
                $activeRulesByBrand[$brandId] = $activeRule;

                if ($activeRule) {
                    $manualRangesByBrand[$brandId] = [
                        'start_date' => $activeRule->start_date->toDateString(),
                        'end_date' => $activeRule->end_date->toDateString(),
                    ];
                }

                continue;
            }

            if (in_array($brandId, $brandIds, true)) {
                $legacyQuartersByBrand[$brandId] = $metrics->quarterForMonth(
                    now()->month,
                    $startMonthsByBrand[$brandId],
                );
            }
        }

        $legacyActualByBrand = $metrics->completedTotalsByBrandForQuarters(
            $year,
            $legacyQuartersByBrand,
            $startMonthsByBrand,
        );
        $manualActualByBrand = $metrics->completedTotalsByBrandForDateRanges($manualRangesByBrand);
        $targets = QuarterlyTarget::query()
            ->where('year', $year)
            ->whereIn('brand_id', $brandIds)
            ->get()
            ->groupBy('brand_id');

        return $brands
            ->map(function ($brand) use ($targets, $legacyActualByBrand, $manualActualByBrand, $activeRulesByBrand, $manualRulesByBrand, $startMonthsByBrand, $metrics) {
                $brandId = (int) $brand->id;
                $brandRules = $manualRulesByBrand->get($brandId, collect());
                $hasManualRules = $brandRules->isNotEmpty();
                $activeRule = $activeRulesByBrand[$brandId] ?? null;

                if ($hasManualRules) {
                    $quarter = $activeRule
                        ? $brandRules->search(fn (QuarterlyTargetRule $rule): bool => $rule->is($activeRule)) + 1
                        : null;
                    $periodStartDate = $activeRule?->start_date?->toDateString();
                    $periodEndDate = $activeRule?->end_date?->toDateString();
                    $periodStartMonth = $activeRule?->start_date?->month;
                    $periodEndMonth = $activeRule?->end_date?->month;
                    $periodLabel = $activeRule?->name ?? 'Tidak ada aturan kuartal aktif';
                    $target = (int) ($activeRule?->target_cups ?? 0);
                    $targetShifts = (int) ($activeRule?->target_shifts ?? 0);
                    $actual = (int) ($manualActualByBrand[$brandId]['cups'] ?? 0);
                    $actualShifts = (int) ($manualActualByBrand[$brandId]['shifts'] ?? 0);
                } else {
                    $quarter = $metrics->quarterForMonth(
                        now()->month,
                        $startMonthsByBrand[$brandId],
                    );
                    [$periodStartMonth, $periodEndMonth] = $metrics->monthRangeForQuarter(
                        $quarter,
                        $startMonthsByBrand[$brandId],
                    );
                    $periodStartDate = null;
                    $periodEndDate = null;
                    $periodLabel = "Q{$quarter}";
                    $configured = $targets->get($brandId)?->firstWhere('quarter', $quarter);
                    $target = (int) ($configured?->target_cups ?? $brand->quarterly_target_cups ?? 0);
                    $targetShifts = (int) ($configured?->target_shifts ?? 0);
                    $actual = (int) ($legacyActualByBrand[$brandId]['cups'] ?? 0);
                    $actualShifts = (int) ($legacyActualByBrand[$brandId]['shifts'] ?? 0);
                }

                return [
                    'brand' => $brand->name,
                    'quarter' => $quarter,
                    'period_label' => $periodLabel,
                    'period_start_date' => $periodStartDate,
                    'period_end_date' => $periodEndDate,
                    'period_start_month' => $periodStartMonth,
                    'period_end_month' => $periodEndMonth,
                    'actual' => $actual,
                    'target' => $target,
                    'percentage' => $target > 0 ? round(($actual / $target) * 100, 1) : 0.0,
                    'actual_shifts' => $actualShifts,
                    'target_shifts' => $targetShifts,
                    'shift_percentage' => $targetShifts > 0
                        ? round(($actualShifts / $targetShifts) * 100, 1)
                        : 0.0,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     team_group_label: string|null,
     *     event_date: string|null,
     *     team_leader_name: string,
     *     spg_name: string,
     *     schools: array<int, array{
     *         id: int,
     *         fjp_number: string,
     *         event_name: string,
     *         brand: string|null,
     *         venue: string|null,
     *         city: string|null,
     *         start_time: string|null,
     *         end_time: string|null
     *     }>
     * }>
     */
    private function picAssignedRegularFjpGroups(User $user, ?int $brandId, ?string $dateFrom, ?string $dateTo): array
    {
        $teamGroupLabel = $this->teamGroupLabelForUser($user);

        if ($teamGroupLabel === null) {
            return [];
        }

        $query = Fjp::query()
            ->with(['brand:id,name', 'venue:id,name,city'])
            ->where('is_non_regular', false)
            ->where('status', Fjp::STATUS_CONFIRM)
            ->where('team_group_label', $teamGroupLabel)
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->orderBy('id');

        if ($dateFrom) {
            $query->whereDate('event_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('event_date', '<=', $dateTo);
        }

        if (! $dateFrom && ! $dateTo) {
            $query->whereDate('event_date', '>=', now());
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        $assignedQuery = (clone $query)
            ->whereNotNull('pic_team_leader_name')
            ->where('pic_team_leader_name', '!=', '')
            ->whereNotNull('pic_spg_name')
            ->where('pic_spg_name', '!=', '');
        $assignedTeamGroupIds = (clone $assignedQuery)
            ->whereNotNull('team_group_id')
            ->distinct()
            ->pluck('team_group_id');
        $assignedIndividualFjpIds = (clone $assignedQuery)
            ->whereNull('team_group_id')
            ->pluck('id');

        if ($assignedTeamGroupIds->isEmpty() && $assignedIndividualFjpIds->isEmpty()) {
            return [];
        }

        $fjps = $query
            ->where(function (Builder $query) use ($assignedTeamGroupIds, $assignedIndividualFjpIds): void {
                $query->whereIn('team_group_id', $assignedTeamGroupIds)
                    ->orWhereIn('id', $assignedIndividualFjpIds);
            })
            ->get([
                'id',
                'fjp_number',
                'event_name',
                'school_name',
                'brand_id',
                'venue_id',
                'team_group_id',
                'team_group_label',
                'city',
                'event_date',
                'start_time',
                'end_time',
                'pic_team_leader_name',
                'pic_spg_name',
            ]);

        return $fjps
            ->groupBy(fn (Fjp $fjp): string => $fjp->team_group_id !== null
                ? ($fjp->event_date?->toDateString() ?? '').'|'.$fjp->team_group_id
                : 'fjp:'.$fjp->id)
            ->map(function (Collection $schools): array {
                $first = $schools->first();
                $assignedFjp = $schools->first(
                    fn (Fjp $fjp): bool => filled($fjp->pic_team_leader_name)
                        && filled($fjp->pic_spg_name),
                );

                return [
                    'id' => (int) $first->id,
                    'team_group_label' => $first->team_group_label,
                    'event_date' => $first->event_date?->toDateString(),
                    'team_leader_name' => $assignedFjp->pic_team_leader_name,
                    'spg_name' => $assignedFjp->pic_spg_name,
                    'schools' => $schools
                        ->map(fn (Fjp $fjp): array => [
                            'id' => (int) $fjp->id,
                            'fjp_number' => $fjp->fjp_number,
                            'event_name' => $fjp->school_name ?: $fjp->event_name,
                            'brand' => $fjp->brand?->name,
                            'venue' => $fjp->venue?->name,
                            'city' => $fjp->city ?: $fjp->venue?->city,
                            'start_time' => $fjp->start_time !== null
                                ? substr((string) $fjp->start_time, 0, 5)
                                : null,
                            'end_time' => $fjp->end_time !== null
                                ? substr((string) $fjp->end_time, 0, 5)
                                : null,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function teamGroupLabelForUser(User $user): ?string
    {
        $emailPrefix = explode('@', $user->email, 2)[0];

        foreach ([$emailPrefix, $user->name] as $identity) {
            if (preg_match('/^(?:tim|team)\s*#?\s*(\d+)$/i', trim($identity), $matches) !== 1) {
                continue;
            }

            $teamNumber = (int) $matches[1];

            if ($teamNumber > 0) {
                return "Tim {$teamNumber}";
            }
        }

        return null;
    }

    private function schoolComparison(?int $brandId = null): array
    {
        return Fjp::query()
            ->whereNotNull('jumlah_siswa_sekolah')
            ->whereNotNull('jumlah_siswa_dapodik')
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->latest()
            ->limit(5)
            ->get(['id', 'event_name', 'jumlah_siswa_sekolah', 'jumlah_siswa_dapodik'])
            ->map(fn (Fjp $fjp) => [
                'id' => $fjp->id,
                'event_name' => $fjp->event_name,
                'sekolah' => $fjp->jumlah_siswa_sekolah,
                'dapodik' => $fjp->jumlah_siswa_dapodik,
                'difference' => $fjp->student_count_difference,
            ])
            ->all();
    }
}
