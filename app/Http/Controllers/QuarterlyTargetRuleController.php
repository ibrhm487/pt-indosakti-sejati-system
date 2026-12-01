<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\QuarterlyTargetRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidationValidator;

class QuarterlyTargetRuleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data): void {
            Brand::query()
                ->whereKey($data['brand_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePeriodDoesNotOverlap(
                (int) $data['brand_id'],
                (int) $data['year'],
                $data['start_date'],
                $data['end_date'],
            );

            QuarterlyTargetRule::query()->create($data);
        });

        return back()->with('success', 'Aturan kuartal berhasil ditambahkan.');
    }

    public function update(Request $request, QuarterlyTargetRule $quarterlyTargetRule): RedirectResponse
    {
        $data = $this->validatedData($request, $quarterlyTargetRule->year);

        DB::transaction(function () use ($data, $quarterlyTargetRule): void {
            Brand::query()
                ->whereKey($quarterlyTargetRule->brand_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePeriodDoesNotOverlap(
                $quarterlyTargetRule->brand_id,
                $quarterlyTargetRule->year,
                $data['start_date'],
                $data['end_date'],
                $quarterlyTargetRule->id,
            );

            $quarterlyTargetRule->update($data);
        });

        return back()->with('success', 'Aturan kuartal berhasil diperbarui.');
    }

    public function destroy(QuarterlyTargetRule $quarterlyTargetRule): RedirectResponse
    {
        $quarterlyTargetRule->delete();

        return back()->with('success', 'Aturan kuartal berhasil dihapus.');
    }

    /**
     * @return array{brand_id?: int, year?: int, name: string, start_date: string, end_date: string, target_shifts: int, target_cups: int}
     */
    private function validatedData(Request $request, ?int $fixedYear = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
            'target_shifts' => ['required', 'integer', 'min:0'],
            'target_cups' => ['required', 'integer', 'min:0'],
        ];

        if ($fixedYear === null) {
            $rules['brand_id'] = ['required', 'integer', 'exists:brands,id'];
            $rules['year'] = ['required', 'integer', 'min:2020', 'max:2100'];
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function (ValidationValidator $validator) use ($fixedYear): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $validator->getData();
            $year = $fixedYear ?? (int) $data['year'];
            $startDate = Carbon::createFromFormat('Y-m-d', $data['start_date']);
            $endDate = Carbon::createFromFormat('Y-m-d', $data['end_date']);

            if ($startDate->year !== $year) {
                $validator->errors()->add('start_date', 'Tanggal mulai harus berada pada tahun aturan.');
            }

            if ($endDate->year !== $year) {
                $validator->errors()->add('end_date', 'Tanggal akhir harus berada pada tahun aturan.');
            }

            if ($endDate->lt($startDate)) {
                $validator->errors()->add('end_date', 'Tanggal akhir tidak boleh sebelum tanggal mulai.');
            }
        });

        return $validator->validate();
    }

    private function ensurePeriodDoesNotOverlap(
        int $brandId,
        int $year,
        string $startDate,
        string $endDate,
        ?int $exceptRuleId = null,
    ): void {
        $overlaps = QuarterlyTargetRule::query()
            ->where('brand_id', $brandId)
            ->where('year', $year)
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->when($exceptRuleId, fn ($query) => $query->where('id', '<>', $exceptRuleId))
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'start_date' => 'Periode aturan tidak boleh bertumpang tindih dengan aturan lain pada brand dan tahun yang sama.',
            ]);
        }
    }
}
