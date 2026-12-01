<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_documentations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'created_at']);
        });

        Schema::create('kitchen_documentation_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_documentation_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->text('caption')->nullable();
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('original_name');
            $table->timestamps();
        });

        Schema::create('kitchen_equipments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('quantity')->default(0);
            $table->string('condition', 120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_equipments');
        Schema::dropIfExists('kitchen_documentation_photos');
        Schema::dropIfExists('kitchen_documentations');
    }
};
