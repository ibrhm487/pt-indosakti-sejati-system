<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fjp', function (Blueprint $table): void {
            $table->text('needs')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fjp', function (Blueprint $table): void {
            $table->dropColumn('needs');
        });
    }
};
