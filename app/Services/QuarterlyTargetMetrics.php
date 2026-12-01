<?php

namespace App\Services;

use App\Models\QuarterlyTarget;
use App\Models\QuarterlyTargetRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QuarterlyTargetMetrics
{
    private const DEFAULT_START_MONTHS = [1 => 1, 2 => 4, 3 => 7, 4 => 10];

    /**
     * @param  array<int, int>  $brandIds
     * @return Collection<int, Collection<int, QuarterlyTargetRule>>
     */
    public function rulesByBrandYear(int $year, array $brandIds): Collection
    {
        if ($brandIds === []) {
            return collect();
        }

        return QuarterlyTargetRule::query()
            ->where('year', $year)
            ->whereIn('brand_id', $brandIds)
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->groupBy('brand_id');
    }

    /**
     * @param  array<int, int>  $brandIds
     * @return array<int, array<int, int>>
     */
    public function startMonthsByBrand(int $year, array $brandIds): array
    {
        $startMonthsByBrand = [];

        foreach ($brandIds as $brandId) {
            $startMonthsByBrand[(int) $brandId] = self::DEFAULT_START_MONTHS;
        }

        QuarterlyTarget::query()
            ->where('year', $year)
            ->whereIn('brand_id', $brandIds)
            ->get(['brand_id', 'quarter', 'start_month'])
            ->each(function (QuarterlyTarget $target) use (&$startMonthsByBrand): void {
                $startMonthsByBrand[$target->brand_id][$target->quarter] = $target->start_month;
            });

        return $startMonthsByBrand;
    }

    /**
     * @param  array<int, int>  $startMonths
     * @return array{0: int, 1: int}
     */
    public function monthRangeForQuarter(int $quarter, array $startMonths): array
    {
        $start = $startMonths[$quarter] ?? self::DEFAULT_START_MONTHS[$quarter];
        $end = isset($startMonths[$quarter + 1])
            ? $startMonths[$quarter + 1] - 1
            : 12;

        return [$start, $end];
    }

    /**
     * @param  array<int, int>  $startMonths
     */
    public function quarterForMonth(int $month, array $startMonths): int
    {
        for ($quarter = 4; $quarter >= 1; $quarter--) {
            if (($startMonths[$quarter] ?? self::DEFAULT_START_MONTHS[$quarter]) <= $month) {
                return $quarter;
            }
        }

        return 1;
    }

    /**
     * Count one shift per completed team group and use manually entered school
     * student counts as cups.
     *
     * @param  array<int, int>  $quartersByBrand
     * @param  array<int, array<int, int>>  $startMonthsByBrand
     * @return array<int, array{cups: int, shifts: int}>
     */
    public function completedTotalsByBrandForQuarters(
        int $year,
        array $quartersByBrand,
        array $startMonthsByBrand,
    ): array {
        $brandIds = array_map('intval', array_keys($quartersByBrand));
        $totals = array_fill_keys($brandIds, ['cups' => 0, 'shifts' => 0]);

        if ($brandIds === []) {
            return $totals;
        }

        $this->completedTeamGroups()
            ->whereYear('event_date', $year)
            ->whereIn('brand_id', $brandIds)
            ->get()
            ->each(function (object $row) use (&$totals, $quartersByBrand, $startMonthsByBrand): void {
                $brandId = (int) $row->brand_id;
                $quarter = (int) ($quartersByBrand[$brandId] ?? 0);

                if ($quarter < 1 || $quarter > 4) {
                    return;
                }

                [$startMonth, $endMonth] = $this->monthRangeForQuarter(
                    $quarter,
                    $startMonthsByBrand[$brandId] ?? self::DEFAULT_START_MONTHS,
                );
                $eventMonth = Carbon::parse($row->event_date)->month;

                if ($eventMonth < $startMonth || $eventMonth > $endMonth) {
                    return;
                }

                $this->addCompletedGroupTotals($totals, $brandId, $row);
            });

        return $totals;
    }

    /**
     * @param  array<int, array{start_date: string, end_date: string}>  $dateRangesByBrand
     * @return array<int, array{cups: int, shifts: int}>
     *
     * Unassigned FJP rows count only when their date matches exactly one requested brand range.
     */
    public function completedTotalsByBrandForDateRanges(array $dateRangesByBrand): array
    {
        $periods = [];

        foreach ($dateRangesByBrand as $brandId => $range) {
            $periods[(int) $brandId] = [
                'brand_id' => (int) $brandId,
                ...$range,
            ];
        }

        return $this->completedTotalsByPeriods($periods);
    }

    /**
     * @param  array<int, array{brand_id: int, start_date: string, end_date: string}>  $periods
     * @return array<int, array{cups: int, shifts: int}>
     */
    public function completedTotalsByPeriods(array $periods): array
    {
        $totals = array_fill_keys(array_map('intval', array_keys($periods)), ['cups' => 0, 'shifts' => 0]);

        if ($periods === []) {
            return $totals;
        }

        $brandIds = array_values(array_unique(array_map(
            fn (array $period): int => (int) $period['brand_id'],
            $periods,
        )));
        $startDate = collect($periods)->min('start_date');
        $endDate = collect($periods)->max('end_date');

        $this->completedTeamGroups()
            ->where(function ($query) use ($brandIds): void {
                $query->whereIn('brand_id', $brandIds)
                    ->orWhereNull('brand_id');
            })
            ->whereDate('event_date', '>=', $startDate)
            ->whereDate('event_date', '<=', $endDate)
            ->get()
            ->each(function (object $row) use (&$totals, $periods): void {
                $date = Carbon::parse($row->event_date)->toDateString();
                $matchingPeriodId = null;

                foreach ($periods as $periodId => $period) {
                    if (($row->brand_id !== null && (int) $row->brand_id !== (int) $period['brand_id'])
                        || $date < $period['start_date']
                        || $date > $period['end_date']) {
                        continue;
                    }

                    if ($matchingPeriodId !== null) {
                        return;
                    }

                    $matchingPeriodId = (int) $periodId;
                }

                if ($matchingPeriodId !== null) {
                    $this->addCompletedGroupTotals($totals, $matchingPeriodId, $row);
                }
            });

        return $totals;
    }

    private function completedTeamGroups(): Builder
    {
        return DB::table('fjp')
            ->where('status', 'done')
            ->where('is_non_regular', false)
            ->whereNull('deleted_at')
            ->whereNotNull('event_date')
            ->groupBy('brand_id', 'event_date', 'team_group_label')
            ->selectRaw(
                'brand_id, event_date, team_group_label, SUM(COALESCE(jumlah_siswa_sekolah, 0)) as cups',
            );
    }

    /**
     * @param  array<int, array{cups: int, shifts: int}>  $totals
     */
    private function addCompletedGroupTotals(array &$totals, int $brandId, object $row): void
    {
        $totals[$brandId]['cups'] += (int) $row->cups;
        // FJP rows for the same named team represent one shift, even if older
        // records have different group IDs for the team's schools.
        $totals[$brandId]['shifts'] += $row->team_group_label !== null ? 1 : 0;
    }
}
