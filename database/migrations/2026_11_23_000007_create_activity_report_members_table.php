<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_report_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_report_id')->constrained('activity_reports')->cascadeOnDelete();
            $table->string('name');
            $table->string('position', 50);
            $table->timestamps();
            $table->index(['activity_report_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_report_members');
    }
};
