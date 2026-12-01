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
        Schema::create('team_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('event_name', 255);
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->date('event_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('venue', 255);
            $table->text('location')->nullable();
            $table->unsignedSmallInteger('team_number');
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['event_date', 'start_time']);
            $table->unique(['event_date', 'event_name', 'team_number']);
        });

        Schema::create('team_schedule_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('personnel')->restrictOnDelete();
            $table->string('position', 30);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['team_schedule_id', 'personnel_id']);
            $table->unique(['team_schedule_id', 'position']);
            $table->index('personnel_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_schedule_members');
        Schema::dropIfExists('team_schedules');
    }
};
