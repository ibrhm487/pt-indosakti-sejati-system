<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\QuarterlyTarget;
use App\Models\QuarterlyTargetRule;
use App\Services\QuarterlyTargetMetrics;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class QuarterlyTargetController extends Controller
{
    /**
     * Operational "Target Kuartal per Brand" page (admin + permitter):
     * show all configured quarters for one selected brand and year.
     */
    public function index(Request $request, QuarterlyTargetMetrics $metrics): Response
    {
        $year = $this->year($request);

        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'quarterly_target_cups']);
        $brand = $brands->firstWhere('id', $request->integer('brand')) ?? $brands->first();
        $brandIds = $brands->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $manualRulesByBrand = $metrics->rulesByBrandYear($year, $brandIds);
        $allManualRules = $manualRulesByBrand->flatten(1);
        $dateRangesByRule = $allManualRules->mapWithKeys(fn (QuarterlyTargetRule $rule): array => [
            $rule->id => [
                'brand_id' => (int) $rule->brand_id,
                'start_date' => $rule->start_date->toDateString(),
                'end_date' => $rule->end_date->toDateString(),
            ],
        ])->all();
        $actualsByRule = $metrics->completedTotalsByPeriods($dateRangesByRule);
        $periods = collect();

        if ($brand !== null) {
            $brandId = (int) $brand->id;
            $manualRules = $manualRulesByBrand->get($brandId, collect());

            if ($manualRules->isNotEmpty()) {
                $periods = $manualRules->map(function (QuarterlyTargetRule $rule) use ($actualsByRule): array {
                    $actual = $actualsByRule[$rule->id] ?? ['cups' => 0, 'shifts' => 0];

                    return $this->periodRow(
                        id: $rule->id,
                        name: $rule->name,
                        targetCups: $rule->target_cups,
                        targetShifts: $rule->target_shifts,
                        actualCups: $actual['cups'],
                        actualShifts: $actual['shifts'],
                        startDate: $rule->start_date->toDateString(),
                        endDate: $rule->end_date->toDateString(),
                        startMonth: $rule->start_date->month,
                        endMonth: $rule->end_date->month,
                        isManualRule: true,
                        quarter: null,
                    );
                })->values();
            } else {
                $startMonthsByBrand = $metrics->startMonthsByBrand($year, [$brandId]);
                $configuredTargets = QuarterlyTarget::query()
                    ->where('year', $year)
                    ->where('brand_id', $brandId)
                    ->get()
                    ->keyBy('quarter');

                $periods = collect(range(1, 4))->map(function (int $quarter) use (
                    $year,
                    $brand,
                    $brandId,
                    $metrics,
                    $startMonthsByBrand,
                    $configuredTargets,
                ): array {
                    [$startMonth, $endMonth] = $metrics->monthRangeForQuarter(
                        $quarter,
                        $startMonthsByBrand[$brandId],
                    );
                    $actual = $metrics->completedTotalsByBrandForQuarters(
                        $year,
                        [$brandId => $quarter],
                        $startMonthsByBrand,
                    )[$brandId] ?? ['cups' => 0, 'shifts' => 0];
                    $configured = $configuredTargets->get($quarter);

                    return $this->periodRow(
                        id: $quarter,
                        name: "Q{$quarter}",
                        targetCups: (int) ($configured?->target_cups ?? $brand->quarterly_target_cups ?? 0),
                        targetShifts: (int) ($configured?->target_shifts ?? 0),
                        actualCups: $actual['cups'],
                        actualShifts: $actual['shifts'],
                        startDate: null,
                        endDate: null,
                        startMonth: $startMonth,
                        endMonth: $endMonth,
                        isManualRule: false,
                        quarter: $quarter,
                        isConfigured: $configured !== null,
                    );
                })->values();
            }
        }

        return Inertia::render('Targets/Quarterly', [
            'brands' => $brands->map(fn (Brand $brand): array => [
                'id' => $brand->id,
                'name' => $brand->name,
            ])->values(),
            'brandId' => $brand?->id,
            'filters' => ['year' => $year, 'brand' => $brand?->id],
            'periods' => $periods,
        ]);
    }

    /**
     * PUT quarterly-targets/{brand} — single-quarter update from the
     * per-brand operational table.
     */
    public function updateForBrand(Request $request, Brand $brand, QuarterlyTargetMetrics $metrics)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
            'target_cups' => ['required', 'integer', 'min:0'],
            'target_shifts' => ['sometimes', 'integer', 'min:0'],
        ]);

        $target = QuarterlyTarget::query()->firstOrNew([
            'brand_id' => $brand->id,
            'year' => $data['year'],
            'quarter' => $data['quarter'],
        ]);
        $target->start_month ??= $metrics->startMonthsByBrand($data['year'], [$brand->id])[$brand->id][$data['quarter']];
        $target->target_cups = $data['target_cups'];
        $target->target_shifts = $data['target_shifts'] ?? $target->target_shifts ?? 0;
        $target->save();

        return back()->with('success', 'Target quartal berhasil disimpan.');
    }

    /**
     * Admin settings page: manage manual date ranges for one brand.
     */
    public function adminIndex(Request $request): Response
    {
        return $this->renderBrandQuarterEditor(
            $request,
            'Admin/QuarterlyTargets/Index',
        );
    }

    /**
     * FJP workspace tab: same manual date-range editor for permitter.
     */
    public function fjpIndex(Request $request): Response
    {
        return $this->renderBrandQuarterEditor(
            $request,
            'Fjp/QuarterlyTargets',
        );
    }

    /**
     * PUT admin/quarterly-targets & PUT /fjp/target-quartal — bulk update
     * of the four quarters for a single brand.
     */
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'targets' => ['required', 'array', 'size:4'],
            'targets.*.quarter' => ['required', 'integer', 'min:1', 'max:4', 'distinct'],
            'targets.*.start_month' => ['required', 'integer', 'min:1', 'max:12'],
            'targets.*.target_cups' => ['required', 'integer', 'min:0'],
            'targets.*.target_shifts' => ['sometimes', 'integer', 'min:0'],
        ]);

        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $targets = collect($validator->getData()['targets'])->keyBy(
                fn (array $target): int => (int) $target['quarter'],
            );

            if ((int) $targets->get(1)['start_month'] !== 1) {
                $firstQuarterIndex = collect($validator->getData()['targets'])->search(
                    fn (array $target): bool => (int) $target['quarter'] === 1,
                );
                $validator->errors()->add(
                    "targets.{$firstQuarterIndex}.start_month",
                    'Q1 harus dimulai pada bulan Januari.',
                );

                return;
            }

            for ($quarter = 2; $quarter <= 4; $quarter++) {
                if ((int) $targets->get($quarter)['start_month'] <= (int) $targets->get($quarter - 1)['start_month']) {
                    $targetIndex = collect($validator->getData()['targets'])->search(
                        fn (array $target): bool => (int) $target['quarter'] === $quarter,
                    );

                    $validator->errors()->add(
                        "targets.{$targetIndex}.start_month",
                        'Bulan mulai tiap kuartal harus berurutan dan tidak boleh berulang.',
                    );
                }
            }
        });

        $data = $validator->validate();

        DB::transaction(function () use ($data): void {
            foreach ($data['targets'] as $targetData) {
                $target = QuarterlyTarget::query()->firstOrNew([
                    'brand_id' => $data['brand_id'],
                    'year' => $data['year'],
                    'quarter' => $targetData['quarter'],
                ]);
                $target->start_month = $targetData['start_month'];
                $target->target_cups = $targetData['target_cups'];
                $target->target_shifts = $targetData['target_shifts'] ?? $target->target_shifts ?? 0;
                $target->save();
            }
        });

        return back()->with('success', 'Target quartal berhasil disimpan.');
    }

    private function renderBrandQuarterEditor(Request $request, string $component): Response
    {
        $year = $this->year($request);

        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $brand = $brands->firstWhere('id', $request->integer('brand'))
            ?? $brands->first();

        $targets = $brand
            ? $this->quarterRowsFor($brand->id, $year)
            : collect();
        $rules = $brand
            ? $this->manualRulesFor($brand->id, $year)
            : collect();

        return Inertia::render($component, [
            'brands' => $brands->values(),
            'brandId' => $brand?->id,
            'year' => $year,
            'years' => range($year - 2, $year + 1),
            'targets' => $targets,
            'rules' => $rules,
        ]);
    }

    /**
     * @return array{
     *     id: int,
     *     quarter: int|null,
     *     name: string,
     *     start_date: string|null,
     *     end_date: string|null,
     *     start_month: int,
     *     end_month: int,
     *     target_cups: int,
     *     actual_cups: int,
     *     remaining_cups: int,
     *     percentage: float,
     *     target_shifts: int,
     *     actual_shifts: int,
     *     remaining_shifts: int,
     *     shift_percentage: float,
     *     is_manual_rule: bool,
     *     is_configured: bool
     * }
     */
    private function periodRow(
        int $id,
        string $name,
        int $targetCups,
        int $targetShifts,
        int $actualCups,
        int $actualShifts,
        ?string $startDate,
        ?string $endDate,
        int $startMonth,
        int $endMonth,
        bool $isManualRule,
        ?int $quarter,
        bool $isConfigured = true,
    ): array {
        return [
            'id' => $id,
            'quarter' => $quarter,
            'name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_month' => $startMonth,
            'end_month' => $endMonth,
            'target_cups' => $targetCups,
            'actual_cups' => $actualCups,
            'remaining_cups' => max(0, $targetCups - $actualCups),
            'percentage' => $targetCups > 0 ? round(($actualCups / $targetCups) * 100, 1) : 0.0,
            'target_shifts' => $targetShifts,
            'actual_shifts' => $actualShifts,
            'remaining_shifts' => max(0, $targetShifts - $actualShifts),
            'shift_percentage' => $targetShifts > 0 ? round(($actualShifts / $targetShifts) * 100, 1) : 0.0,
            'is_manual_rule' => $isManualRule,
            'is_configured' => $isConfigured,
        ];
    }

    /**
     * @return Collection<int, array{id: int, name: string, start_date: string, end_date: string, target_cups: int, target_shifts: int}>
     */
    private function manualRulesFor(int $brandId, int $year): Collection
    {
        return QuarterlyTargetRule::query()
            ->where('brand_id', $brandId)
            ->where('year', $year)
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->map(fn (QuarterlyTargetRule $rule): array => [
                'id' => $rule->id,
                'name' => $rule->name,
                'start_date' => $rule->start_date->toDateString(),
                'end_date' => $rule->end_date->toDateString(),
                'target_cups' => $rule->target_cups,
                'target_shifts' => $rule->target_shifts,
            ])
            ->values();
    }

    /**
     * @return Collection<int, array{id: int|null, quarter: int, start_month: int, target_cups: int, target_shifts: int}>
     */
    private function quarterRowsFor(int $brandId, int $year)
    {
        $configured = QuarterlyTarget::query()
            ->where('brand_id', $brandId)
            ->where('year', $year)
            ->get()
            ->keyBy('quarter');

        return collect(range(1, 4))->map(function ($q) use ($configured) {
            $row = $configured->get($q);

            return [
                'id' => $row?->id,
                'quarter' => $q,
                'start_month' => $row?->start_month ?? ($q - 1) * 3 + 1,
                'target_cups' => (int) ($row->target_cups ?? 0),
                'target_shifts' => (int) ($row->target_shifts ?? 0),
            ];
        })->values();
    }

    private function year(Request $request): int
    {
        $year = (int) $request->integer('year');

        return $year ?: now()->year;
    }
}
