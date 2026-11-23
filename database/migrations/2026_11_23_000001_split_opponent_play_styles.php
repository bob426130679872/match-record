<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 對手打法從一串標籤改成四區：持拍手、持拍方式、正手配置、反手配置。
 * 舊的右手／左手搬到持拍手、橫拍／直拍搬到持拍方式；其他舊標籤（反膠、長顆、生顆、削球）
 * 分不出正反手，寫進該場備註保留下來，讓使用者自己重新歸類。
 */
return new class extends Migration
{
    private const array OLD_LABELS = [
        'right' => '右手', 'left' => '左手', 'shakehand' => '橫拍', 'penhold' => '直拍',
        'inverted' => '反膠', 'long_pips' => '長顆', 'short_pips' => '生顆', 'chopper' => '削球',
    ];

    public function up(): void
    {
        Schema::table('matchups', function (Blueprint $table) {
            $table->string('opponent_hand', 10)->nullable()->after('opponent_name');
            $table->string('opponent_grip', 10)->nullable()->after('opponent_hand');
            $table->string('opponent_forehand', 30)->nullable()->after('opponent_grip');
            $table->string('opponent_backhand', 30)->nullable()->after('opponent_forehand');
        });

        DB::table('matchups')->whereNotNull('play_styles')->orderBy('id')->each(function (object $row) {
            /** @var list<string> $styles */
            $styles = json_decode((string) $row->play_styles, true) ?: [];
            $hand = collect(['right', 'left'])->first(fn (string $h) => in_array($h, $styles, true));
            $grip = collect(['shakehand', 'penhold'])->first(fn (string $g) => in_array($g, $styles, true));
            $rest = array_values(array_diff($styles, ['right', 'left', 'shakehand', 'penhold']));

            $notes = $row->notes;
            if ($rest !== []) {
                $line = '（舊打法標籤：'.implode('、', array_map(fn (string $s) => self::OLD_LABELS[$s] ?? $s, $rest)).'）';
                $notes = blank($notes) ? $line : $notes."\n".$line;
            }

            DB::table('matchups')->where('id', $row->id)->update(['opponent_hand' => $hand, 'opponent_grip' => $grip, 'notes' => $notes]);
        });

        Schema::table('matchups', function (Blueprint $table) {
            $table->dropColumn('play_styles');
        });
    }

    public function down(): void
    {
        Schema::table('matchups', function (Blueprint $table) {
            $table->json('play_styles')->nullable()->after('opponent_name');
        });

        // 正反手配置沒有舊標籤可以對應，只還原持拍手與橫拍／直拍
        DB::table('matchups')->where(fn ($q) => $q->whereNotNull('opponent_hand')->orWhereIn('opponent_grip', ['shakehand', 'penhold']))
            ->update([
                'play_styles' => DB::raw("json_merge_preserve(if(opponent_hand is null, json_array(), json_array(opponent_hand)), if(opponent_grip in ('shakehand', 'penhold'), json_array(opponent_grip), json_array()))"),
            ]);

        Schema::table('matchups', function (Blueprint $table) {
            $table->dropColumn(['opponent_hand', 'opponent_grip', 'opponent_forehand', 'opponent_backhand']);
        });
    }
};
