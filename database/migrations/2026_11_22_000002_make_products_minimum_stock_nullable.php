<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('minimum_stock')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('products')->whereNull('minimum_stock')->update(['minimum_stock' => 0]);

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('minimum_stock')->default(0)->nullable(false)->change();
        });
    }
};
