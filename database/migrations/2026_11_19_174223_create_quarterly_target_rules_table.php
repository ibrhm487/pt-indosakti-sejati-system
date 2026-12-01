<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('quarterly_target_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('name', 80);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('target_shifts')->default(0);
            $table->unsignedInteger('target_cups')->default(0);
            $table->timestamps();
            $table->index(['brand_id', 'year', 'start_date']);
            $table->index(['brand_id', 'year', 'end_date']);
        });

        $legacyTargets = DB::table('quarterly_targets')
            ->whereNotNull('brand_id')
            ->orderBy('year')
            ->orderBy('brand_id')
            ->orderBy('quarter')
            ->get()
            ->groupBy(fn (object $target): string => $target->brand_id.'-'.$target->year);

        foreach ($legacyTargets as $targets) {
            $firstTarget = $targets->first();
            $startMonths = [1 => 1, 2 => 4, 3 => 7, 4 => 10];

            foreach ($targets as $target) {
                if ($target->quarter >= 1 && $target->quarter <= 4 && $target->start_month >= 1 && $target->start_month <= 12) {
                    $startMonths[(int) $target->quarter] = (int) $target->start_month;
                }
            }

            foreach ($targets as $target) {
                $quarter = (int) $target->quarter;

                if ($quarter < 1 || $quarter > 4) {
                    continue;
                }

                $startMonth = $startMonths[$quarter];
                $nextStartMonth = collect($startMonths)
                    ->filter(fn (int $month): bool => $month > $startMonth)
                    ->min();
                $startDate = Carbon::createFromDate((int) $firstTarget->year, $startMonth, 1);
                $endDate = $nextStartMonth === null
                    ? Carbon::createFromDate((int) $firstTarget->year, 12, 31)
                    : Carbon::createFromDate((int) $firstTarget->year, $nextStartMonth, 1)->subDay();

                DB::table('quarterly_target_rules')->insert([
                    'brand_id' => $firstTarget->brand_id,
                    'year' => $firstTarget->year,
                    'name' => 'Q'.$quarter,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'target_shifts' => $target->target_shifts ?? 0,
                    'target_cups' => $target->target_cups,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quarterly_target_rules');
    }
};
