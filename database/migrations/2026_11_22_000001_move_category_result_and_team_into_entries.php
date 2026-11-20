<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 賽事層級的「參賽組別、最終成績、隊名」全部收進參賽項目，之後只有一個地方記這些資料。
 *
 * - 還沒有參賽項目的賽事：依原本的組別建一個項目（單打／雙打／團體／友誼賽），
 *   搬入最終成績與隊名，標籤用組別名稱，賽事底下的對戰全部掛到這個項目。
 * - 已經有參賽項目的賽事：原本的成績、隊名若沒有任何項目記到，補到第一個項目。
 */
return new class extends Migration
{
    private const array NAMES = [
        'singles' => '單打',
        'doubles' => '雙打',
        'team' => '團體',
        'friendly' => '友誼賽',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            foreach (DB::table('tournaments')->orderBy('id')->get() as $tournament) {
                /** @var stdClass $tournament */
                $this->moveIntoEntries($tournament);
            }
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn(['category', 'result_label', 'team_name']);
        });
    }

    private function moveIntoEntries(stdClass $tournament): void
    {
        $now = now();
        $entries = DB::table('tournament_entries')->where('tournament_id', $tournament->id)->orderBy('sort_order')->get();

        if ($entries->isNotEmpty()) {
            /** @var stdClass $first */
            $first = $entries->first();
            $changes = [];
            if ($tournament->team_name !== null && $entries->whereNotNull('team_name')->isEmpty()) {
                $changes['team_name'] = $tournament->team_name;
            }
            if ($tournament->result_label !== null && $entries->whereNotNull('result')->isEmpty()) {
                $changes['result'] = mb_substr($tournament->result_label, 0, 50);
            }
            if ($changes !== []) {
                DB::table('tournament_entries')->where('id', $first->id)->update([...$changes, 'updated_at' => $now]);
            }

            return;
        }

        $name = self::NAMES[$tournament->category] ?? '單打';

        $entryId = DB::table('tournament_entries')->insertGetId([
            'tournament_id' => $tournament->id,
            'name' => $name,
            'team_name' => $tournament->team_name,
            'result' => $tournament->result_label === null ? null : mb_substr($tournament->result_label, 0, 50),
            'sort_order' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tagId = DB::table('tags')->where('user_id', $tournament->user_id)->where('name', $name)->value('id')
            ?? DB::table('tags')->insertGetId(['user_id' => $tournament->user_id, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('entry_tag')->insert(['tournament_entry_id' => $entryId, 'tag_id' => $tagId]);

        DB::table('matchups')->where('tournament_id', $tournament->id)->whereNull('tournament_entry_id')
            ->update(['tournament_entry_id' => $entryId]);
        DB::table('team_ties')->where('tournament_id', $tournament->id)->whereNull('tournament_entry_id')
            ->update(['tournament_entry_id' => $entryId]);
    }

    /**
     * 欄位加回來，成績與隊名取第一個項目；組別依第一個項目的名稱猜，猜不到就當單打。
     * 參賽項目保留不刪。
     */
    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->string('category', 20)->default('singles')->after('venue');
            $table->string('result_label', 50)->nullable()->after('category');
            $table->string('team_name', 100)->nullable()->after('result_label');
        });

        $categories = array_flip(self::NAMES);
        foreach (DB::table('tournament_entries')->orderBy('sort_order')->get()->groupBy('tournament_id') as $tournamentId => $entries) {
            /** @var stdClass $first */
            $first = $entries->first();
            DB::table('tournaments')->where('id', $tournamentId)->update([
                'category' => $categories[$first->name] ?? (str_contains($first->name, '團') ? 'team' : 'singles'),
                'result_label' => $first->result,
                'team_name' => $first->team_name,
            ]);
        }
    }
};
