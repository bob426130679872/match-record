<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 既有紀錄沒填對手的補成「姓名不詳」；團體賽完全沒記錄的點維持 null（顯示「未記錄」）。
     */
    public function up(): void
    {
        $recorded = [
            'stage', 'teammates', 'notes', 'our_games', 'their_games', 'won', 'game_scores',
            'opponent_hand', 'opponent_grip', 'opponent_forehand', 'opponent_backhand',
            'second_opponent_hand', 'second_opponent_grip', 'second_opponent_forehand', 'second_opponent_backhand',
        ];

        DB::table('matchups')
            ->where(fn (Builder $q) => $q->whereNull('opponent_name')->orWhere('opponent_name', ''))
            ->where(function (Builder $q) use ($recorded) {
                $q->whereNull('team_tie_id');
                foreach ($recorded as $column) {
                    $q->orWhereNotNull($column);
                }
            })
            ->update(['opponent_name' => '姓名不詳']);
    }

    /**
     * 補上的值和使用者自己填的「姓名不詳」無法區分，不還原。
     */
    public function down(): void {}
};
