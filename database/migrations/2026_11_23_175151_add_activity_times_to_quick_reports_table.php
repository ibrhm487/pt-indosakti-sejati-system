<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->time('activity_start_time')->nullable();
            $table->time('activity_end_time')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->dropColumn(['activity_start_time', 'activity_end_time']);
        });
    }
};
