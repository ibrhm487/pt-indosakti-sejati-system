<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->string('channel', 120)->nullable();
            $table->unsignedInteger('consumer_count')->nullable();
            $table->unsignedInteger('non_consumer_count')->nullable();
            $table->unsignedInteger('switching_target')->nullable();
            $table->unsignedInteger('switching_actual')->nullable();
            $table->unsignedInteger('barcode_scans')->nullable();
            $table->unsignedInteger('school_student_count')->nullable();
            $table->unsignedInteger('school_teacher_count')->nullable();
            $table->unsignedInteger('school_male_student_count')->nullable();
            $table->unsignedInteger('school_female_student_count')->nullable();
            $table->unsignedInteger('school_milo_sachet_count')->nullable();
            $table->unsignedInteger('school_milo_uht_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quick_reports', function (Blueprint $table): void {
            $table->dropColumn([
                'channel', 'consumer_count', 'non_consumer_count', 'switching_target',
                'switching_actual', 'barcode_scans', 'school_student_count',
                'school_teacher_count', 'school_male_student_count',
                'school_female_student_count', 'school_milo_sachet_count', 'school_milo_uht_count',
            ]);
        });
    }
};
