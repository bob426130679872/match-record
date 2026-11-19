<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 舊紀錄常常只記得誰贏誰輸、不記得比分：勝負改存成欄位，局數變成選填。
 * 有局數時 won 仍由局數決定（SaveTournament 處理）。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matchups', function (Blueprint $table) {
            $table->boolean('won')->default(false)->after('their_games');
        });

        DB::table('matchups')->update(['won' => DB::raw('our_games > their_games')]);

        Schema::table('matchups', function (Blueprint $table) {
            $table->unsignedTinyInteger('our_games')->nullable()->change();
            $table->unsignedTinyInteger('their_games')->nullable()->change();
        });
    }

    public function down(): void
    {
        // 比分不詳的場次沒辦法還原成局數，用 1:0／0:1 代替
        DB::table('matchups')->whereNull('our_games')->update([
            'our_games' => DB::raw('if(won, 1, 0)'),
            'their_games' => DB::raw('if(won, 0, 1)'),
        ]);

        Schema::table('matchups', function (Blueprint $table) {
            $table->unsignedTinyInteger('our_games')->nullable(false)->change();
            $table->unsignedTinyInteger('their_games')->nullable(false)->change();
            $table->dropColumn('won');
        });
    }
};
