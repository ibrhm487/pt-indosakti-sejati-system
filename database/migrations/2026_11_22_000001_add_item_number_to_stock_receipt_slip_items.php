<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_receipt_slip_items', function (Blueprint $table) {
            $table->string('item_number', 100)->nullable()->after('product_id');
        });

        // Before Item Number and SKU were separated, the MRS SKU field stored Item Number.
        DB::table('stock_receipt_slip_items')->update(['item_number' => DB::raw('sku')]);
    }

    public function down(): void
    {
        Schema::table('stock_receipt_slip_items', function (Blueprint $table) {
            $table->dropColumn('item_number');
        });
    }
};
