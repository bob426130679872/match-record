<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('venue', 120)->nullable();
            $table->string('category', 20);
            $table->string('result_label', 50)->nullable();
            $table->text('summary')->nullable();
            $table->boolean('is_public')->default(true);
            // 照片表建立後才加外鍵，見下方
            $table->unsignedBigInteger('cover_photo_id')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_public', 'starts_on']);
            $table->index(['is_public', 'starts_on']);
        });

        Schema::create('team_ties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('opponent_team', 100);
            $table->string('stage', 50)->nullable();
            $table->unsignedTinyInteger('our_points');
            $table->unsignedTinyInteger('their_points');
            // false：總點數由各點自動加總；true：使用者手動填寫（只記錄部分點次時）
            $table->boolean('points_manual')->default(false);
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 個人賽的一場與團體賽的一點都存在這裡，統計勝率與交手紀錄只查這張表
        Schema::create('matchups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_tie_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rubber_no')->nullable();
            $table->string('format', 10);
            $table->string('stage', 50)->nullable();
            // 使用者本人是否出賽：個人賽一定是；團體賽隊友出賽的點不計入個人勝率
            $table->boolean('involves_owner')->default(true);
            // 我方其他出賽選手：本人出賽的雙打填搭檔；本人沒出賽時填實際出賽的隊友
            $table->string('teammates', 100)->nullable();
            $table->string('opponent_name', 100);
            $table->json('play_styles')->nullable();
            $table->unsignedTinyInteger('our_games');
            $table->unsignedTinyInteger('their_games');
            // [[11, 8], [9, 11], ...]
            $table->json('game_scores')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('opponent_name');
        });

        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('display_path');
            $table->string('thumb_path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->string('caption', 100)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->foreign('cover_photo_id')->references('id')->on('photos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropForeign(['cover_photo_id']);
        });
        Schema::dropIfExists('photos');
        Schema::dropIfExists('matchups');
        Schema::dropIfExists('team_ties');
        Schema::dropIfExists('tournaments');
    }
};
