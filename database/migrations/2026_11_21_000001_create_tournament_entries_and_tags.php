<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 參賽項目與標籤。
 *
 * 一場賽事可能同時參加好幾個項目（例如大專男單＋社會團體），每個項目各自記隊名、成績與標籤；
 * 個人對戰與團體對決可以掛在某個項目底下，團體賽各點跟著所屬團體對決。
 * 標籤屬於使用者（標籤庫），用過的標籤之後可以直接從選單挑，方便日後依標籤篩選。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        Schema::create('tournament_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->string('team_name', 100)->nullable();
            $table->string('result', 50)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('entry_tag', function (Blueprint $table) {
            $table->foreignId('tournament_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['tournament_entry_id', 'tag_id']);
        });

        Schema::table('matchups', function (Blueprint $table) {
            $table->foreignId('tournament_entry_id')->nullable()->after('team_tie_id')
                ->constrained()->nullOnDelete();
        });

        Schema::table('team_ties', function (Blueprint $table) {
            $table->foreignId('tournament_entry_id')->nullable()->after('tournament_id')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('team_ties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_entry_id');
        });

        Schema::table('matchups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_entry_id');
        });

        Schema::dropIfExists('entry_tag');
        Schema::dropIfExists('tournament_entries');
        Schema::dropIfExists('tags');
    }
};
