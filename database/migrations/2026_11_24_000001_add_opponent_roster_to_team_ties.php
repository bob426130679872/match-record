<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 團體對決的對手名單：填各點的對方選手時可以直接選。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_ties', function (Blueprint $table) {
            $table->json('opponent_roster')->nullable()->after('opponent_team');
        });
    }

    public function down(): void
    {
        Schema::table('team_ties', function (Blueprint $table) {
            $table->dropColumn('opponent_roster');
        });
    }
};
