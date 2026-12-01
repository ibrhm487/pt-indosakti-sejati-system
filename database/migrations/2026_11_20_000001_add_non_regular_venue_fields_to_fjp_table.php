<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fjp', function (Blueprint $table): void {
            $table->boolean('is_non_regular')->default(false)->index();
            $table->string('google_place_id')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fjp', function (Blueprint $table): void {
            $table->dropIndex(['is_non_regular']);
            $table->dropColumn(['is_non_regular', 'google_place_id', 'latitude', 'longitude']);
        });
    }
};
