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
        Schema::table('quick_reports', function (Blueprint $table) {
            Schema::table('quick_reports', function (Blueprint $table): void {
                $table->json('team_members')->nullable();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quick_reports', function (Blueprint $table) {
            Schema::table('quick_reports', function (Blueprint $table): void {
                $table->dropColumn('team_members');
            });
        });
    }
};
