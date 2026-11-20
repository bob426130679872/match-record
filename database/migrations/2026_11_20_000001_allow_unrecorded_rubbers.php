<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 團體賽只記得部分點次時，沒記到的點次也保留下來（對手與勝負都是 null，顯示成「未記錄」），
 * 統計一律排除 won 為 null 的點次。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matchups', function (Blueprint $table) {
            $table->string('opponent_name', 100)->nullable()->change();
            $table->boolean('won')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('matchups')->whereNull('won')->delete();
        DB::table('matchups')->whereNull('opponent_name')->update(['opponent_name' => '']);

        Schema::table('matchups', function (Blueprint $table) {
            $table->string('opponent_name', 100)->nullable(false)->change();
            $table->boolean('won')->nullable(false)->default(false)->change();
        });
    }
};
