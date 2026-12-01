<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->json('school_venues')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->dropColumn('school_venues');
        });
    }
};
