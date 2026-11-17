<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 公開網址 /@username，一律存小寫
            $table->string('username', 30)->unique()->after('id');
            $table->string('avatar_path')->nullable()->after('email');
            $table->string('bio', 200)->nullable()->after('avatar_path');
            $table->string('blade', 100)->nullable()->after('bio');
            $table->string('forehand_rubber', 100)->nullable()->after('blade');
            $table->string('backhand_rubber', 100)->nullable()->after('forehand_rubber');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'avatar_path', 'bio', 'blade', 'forehand_rubber', 'backhand_rubber']);
        });
    }
};
