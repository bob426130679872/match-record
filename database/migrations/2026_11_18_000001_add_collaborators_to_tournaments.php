<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 共同編輯：建立者把賽事的編輯權限開給其他人。
     * lock_version 防止兩個人同時編輯時，後存的人整批蓋掉前一個人的修改。
     */
    public function up(): void
    {
        Schema::create('tournament_collaborators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tournament_id', 'user_id']);
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->unsignedInteger('lock_version')->default(0)->after('is_public');
        });
    }

    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn('lock_version');
        });

        Schema::dropIfExists('tournament_collaborators');
    }
};
