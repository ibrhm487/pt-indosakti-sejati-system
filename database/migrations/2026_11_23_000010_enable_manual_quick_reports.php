<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->foreignId('event_id')->nullable()->change();
            $table->string('manual_brand', 120)->nullable();
            $table->string('manual_venue', 255)->nullable();
            $table->string('manual_city', 120)->nullable();
            $table->string('manual_variant', 20)->nullable();
            $table->date('manual_activity_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->dropColumn(['manual_brand', 'manual_venue', 'manual_city', 'manual_variant', 'manual_activity_date']);
            $table->foreignId('event_id')->nullable(false)->change();
        });
    }
};
