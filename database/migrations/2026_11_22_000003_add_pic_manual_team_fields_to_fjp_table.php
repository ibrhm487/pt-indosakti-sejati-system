<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fjp', function (Blueprint $table): void {
            $table->string('pic_team_leader_name')->nullable();
            $table->string('pic_spg_name')->nullable();
            $table->text('pic_team_member_names')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fjp', function (Blueprint $table): void {
            $table->dropColumn([
                'pic_team_leader_name',
                'pic_spg_name',
                'pic_team_member_names',
            ]);
        });
    }
};
