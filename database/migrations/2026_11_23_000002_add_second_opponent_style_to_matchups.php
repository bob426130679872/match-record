<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 雙打的第二位對手打法；opponent_* 存第一位（單打就是唯一的對手）。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matchups', function (Blueprint $table) {
            $table->string('second_opponent_hand', 10)->nullable()->after('opponent_backhand');
            $table->string('second_opponent_grip', 10)->nullable()->after('second_opponent_hand');
            $table->string('second_opponent_forehand', 30)->nullable()->after('second_opponent_grip');
            $table->string('second_opponent_backhand', 30)->nullable()->after('second_opponent_forehand');
        });
    }

    public function down(): void
    {
        Schema::table('matchups', function (Blueprint $table) {
            $table->dropColumn(['second_opponent_hand', 'second_opponent_grip', 'second_opponent_forehand', 'second_opponent_backhand']);
        });
    }
};
