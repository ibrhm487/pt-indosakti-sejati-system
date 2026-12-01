<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kitchen_equipments', function (Blueprint $table) {
            $table->string('location')->nullable()->after('condition');
        });

        Schema::create('kitchen_equipment_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kitchen_equipment_id')
                ->nullable()
                ->constrained('kitchen_equipments')
                ->nullOnDelete();
            $table->string('equipment_name');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->unsignedInteger('quantity_before')->nullable();
            $table->unsignedInteger('quantity_after')->nullable();
            $table->string('condition_before', 120)->nullable();
            $table->string('condition_after', 120)->nullable();
            $table->string('from_location')->nullable();
            $table->string('to_location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['kitchen_equipment_id', 'occurred_at'], 'kem_equipment_occurred_index');
            $table->index('occurred_at');
        });

        DB::table('kitchen_equipments')->orderBy('id')->get()->each(function (object $equipment): void {
            $occurredAt = $equipment->created_at ?? now();

            DB::table('kitchen_equipment_movements')->insert([
                'kitchen_equipment_id' => $equipment->id,
                'equipment_name' => $equipment->name,
                'type' => 'opening_balance',
                'quantity_before' => 0,
                'quantity_after' => $equipment->quantity,
                'condition_after' => $equipment->condition,
                'to_location' => $equipment->location,
                'notes' => 'Saldo awal sebelum pencatatan riwayat.',
                'occurred_at' => $occurredAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_equipment_movements');
        Schema::table('kitchen_equipments', function (Blueprint $table): void {
            $table->dropColumn('location');
        });
    }
};
