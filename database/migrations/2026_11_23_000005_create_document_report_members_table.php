<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_report_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_report_id')->constrained('document_reports')->cascadeOnDelete();
            $table->string('name');
            $table->string('position', 50);
            $table->timestamps();

            $table->index(['document_report_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_report_members');
    }
};
