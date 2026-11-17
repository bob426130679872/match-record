<?php

namespace App\Queries;

use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * 選手的戰績統計。只算公開賽事、只算本人出賽的單場（團體賽隊友出賽的點不算）。
 */
class PlayerStats
{
    /**
     * @return array{tournaments: int, matches: int, wins: int, losses: int, win_rate: float|null}
     */
    public static function career(User $user): array
    {
        $tournaments = $user->tournaments()->public()->count();

        $row = self::ownerMatchups($user)
            ->selectRaw('count(*) as total, coalesce(sum(our_games > their_games), 0) as wins')
            ->first();

        $total = (int) ($row->total ?? 0);
        $wins = (int) ($row->wins ?? 0);

        return [
            'tournaments' => $tournaments,
            'matches' => $total,
            'wins' => $wins,
            'losses' => $total - $wins,
            'win_rate' => $total > 0 ? round($wins / $total * 100, 1) : null,
        ];
    }

    /**
     * 最常交手的對手與戰績。
     *
     * @return array<int, array{name: string, matches: int, wins: int, losses: int}>
     */
    public static function frequentOpponents(User $user, int $limit = 10): array
    {
        return self::ownerMatchups($user)
            ->selectRaw('opponent_name as name, count(*) as matches, sum(our_games > their_games) as wins')
            ->groupBy('opponent_name')
            ->havingRaw('count(*) >= 2')
            ->orderByDesc('matches')
            ->orderBy('opponent_name')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'name' => (string) $row->name,
                'matches' => (int) $row->matches,
                'wins' => (int) $row->wins,
                'losses' => (int) $row->matches - (int) $row->wins,
            ])
            ->values()
            ->all();
    }

    /**
     * 本人在公開賽事中出賽的單場。
     */
    public static function ownerMatchups(User $user): QueryBuilder
    {
        return DB::table('matchups')
            ->join('tournaments', 'tournaments.id', '=', 'matchups.tournament_id')
            ->where('tournaments.user_id', $user->id)
            ->where('tournaments.is_public', true)
            ->where('matchups.involves_owner', true);
    }

    /**
     * 列表卡片用：每個賽事本人出賽的勝場數與敗場數（wins_count、losses_count）。
     *
     * @param  Builder<Tournament>  $query
     * @return Builder<Tournament>
     */
    public static function withRecord(Builder $query): Builder
    {
        return $query->withCount([
            'allMatchups as wins_count' => fn (Builder $q) => $q->where('involves_owner', true)->whereColumn('our_games', '>', 'their_games'),
            'allMatchups as losses_count' => fn (Builder $q) => $q->where('involves_owner', true)->whereColumn('our_games', '<', 'their_games'),
        ]);
    }
}
