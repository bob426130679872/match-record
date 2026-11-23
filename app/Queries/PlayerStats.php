<?php

namespace App\Queries;

use App\Enums\MatchFormat;
use App\Models\Matchup;
use App\Models\Tournament;
use App\Models\User;
use App\Support\OpponentStyle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * 選手的戰績統計。只算公開賽事、只算本人出賽的單場（團體賽隊友出賽的點不算）。
 * 勝敗以「一場一場的對戰」為單位，不是團體對決的勝負；單打和雙打一律分開算，
 * 生涯勝率、常交手、交手紀錄都只看單打。
 */
class PlayerStats
{
    /**
     * 生涯數據：參賽數＋依篩選條件計算的單打與雙打戰績（分開算）。
     *
     * @return array{tournaments: int, singles: array<string, int|float|null>, doubles: array<string, int|float|null>}
     */
    public static function career(User $user, StatsFilter $filter = new StatsFilter): array
    {
        return [
            'tournaments' => $user->tournaments()->public()->count(),
            'singles' => self::record($user, $filter, MatchFormat::Singles),
            'doubles' => self::record($user, $filter, MatchFormat::Doubles),
        ];
    }

    /**
     * @return array{matches: int, wins: int, losses: int, win_rate: float|null, games_won: int, games_lost: int}
     */
    private static function record(User $user, StatsFilter $filter, MatchFormat $format): array
    {
        $row = self::filteredMatchups($user, $filter)
            ->where('matchups.format', $format->value)
            ->selectRaw('count(*) as total')
            ->selectRaw('coalesce(sum(matchups.won), 0) as wins')
            ->selectRaw('coalesce(sum(matchups.our_games), 0) as games_won')
            ->selectRaw('coalesce(sum(matchups.their_games), 0) as games_lost')
            ->first();

        $total = (int) ($row->total ?? 0);
        $wins = (int) ($row->wins ?? 0);

        return [
            'matches' => $total,
            'wins' => $wins,
            'losses' => $total - $wins,
            'win_rate' => $total > 0 ? round($wins / $total * 100, 1) : null,
            'games_won' => (int) ($row->games_won ?? 0),
            'games_lost' => (int) ($row->games_lost ?? 0),
        ];
    }

    /**
     * 本人出賽、符合篩選條件的單場。團體賽的點沿用團體對決的賽程階段。
     */
    public static function filteredMatchups(User $user, StatsFilter $filter): QueryBuilder
    {
        return self::ownerMatchups($user)
            ->leftJoin('team_ties', 'team_ties.id', '=', 'matchups.team_tie_id')
            ->when($filter->source === StatsFilter::SOURCE_INDIVIDUAL, fn (QueryBuilder $q) => $q->whereNull('matchups.team_tie_id'))
            ->when($filter->source === StatsFilter::SOURCE_TEAM, fn (QueryBuilder $q) => $q->whereNotNull('matchups.team_tie_id'))
            ->when($filter->year, fn (QueryBuilder $q, int $year) => $q->whereYear('tournaments.starts_on', $year))
            ->when($filter->stage, fn (QueryBuilder $q, string $stage) => $q->whereRaw('coalesce(matchups.stage, team_ties.stage) = ?', [$stage]))
            ->when($filter->playStyle ? OpponentStyle::parseFilter($filter->playStyle) : null, fn (QueryBuilder $q, array $style) => $q->where(
                // 雙打任一位對手符合就算
                fn (QueryBuilder $w) => $w->where('matchups.'.$style[0], $style[1])->orWhere('matchups.second_'.$style[0], $style[1])
            ))
            ->when($filter->opponent, fn (QueryBuilder $q, string $opponent) => $q->where('matchups.opponent_name', 'like', '%'.addcslashes($opponent, '%_\\').'%'))
            ->when($filter->tags !== [], fn (QueryBuilder $q) => $q->whereIn('matchups.tournament_entry_id', TagMatch::entryIds($user->id, $filter->tags)));
    }

    /**
     * 篩選器用：本人出賽過的賽程階段。
     *
     * @return array<int, string>
     */
    public static function stages(User $user): array
    {
        return self::ownerMatchups($user)
            ->leftJoin('team_ties', 'team_ties.id', '=', 'matchups.team_tie_id')
            ->selectRaw('distinct coalesce(matchups.stage, team_ties.stage) as stage')
            ->pluck('stage')
            ->filter()
            ->map(fn ($stage) => (string) $stage)
            ->sort()
            ->values()
            ->all();
    }

    /**
     * 篩選器用：公開賽事的參賽項目上用過的標籤。
     *
     * @return list<string>
     */
    public static function publicTags(User $user): array
    {
        return array_values(DB::table('tags')
            ->join('entry_tag', 'entry_tag.tag_id', '=', 'tags.id')
            ->join('tournament_entries', 'tournament_entries.id', '=', 'entry_tag.tournament_entry_id')
            ->join('tournaments', 'tournaments.id', '=', 'tournament_entries.tournament_id')
            ->where('tags.user_id', $user->id)
            ->where('tournaments.is_public', true)
            ->distinct()
            ->orderBy('tags.name')
            ->pluck('tags.name')
            ->map(fn ($name) => (string) $name)
            ->all());
    }

    /**
     * 最常交手的單打對手與戰績。
     *
     * @return array<int, array{name: string, matches: int, wins: int, losses: int}>
     */
    public static function frequentOpponents(User $user, int $limit = 10): array
    {
        return self::ownerMatchups($user)
            ->where('matchups.format', MatchFormat::Singles->value)
            ->whereNotNull('matchups.opponent_name')
            ->where('matchups.opponent_name', '!=', Matchup::UNKNOWN_OPPONENT)
            ->selectRaw('opponent_name as name, count(*) as matches, sum(won) as wins')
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
     * 本人在公開賽事中出賽的單場（不含團體賽未記錄的點）。
     */
    public static function ownerMatchups(User $user): QueryBuilder
    {
        return DB::table('matchups')
            ->join('tournaments', 'tournaments.id', '=', 'matchups.tournament_id')
            ->where('tournaments.user_id', $user->id)
            ->where('tournaments.is_public', true)
            ->where('matchups.involves_owner', true)
            ->whereNotNull('matchups.won');
    }

    /**
     * 列表卡片用：每個賽事本人出賽的單打勝敗（wins_count、losses_count）與雙打勝敗
     * （doubles_wins_count、doubles_losses_count），兩者分開。
     *
     * @param  Builder<Tournament>  $query
     * @return Builder<Tournament>
     */
    public static function withRecord(Builder $query): Builder
    {
        $count = fn (MatchFormat $format, bool $won) => fn (Builder $q) => $q
            ->where('involves_owner', true)
            ->where('format', $format->value)
            ->where('won', $won);

        return $query->withCount([
            'allMatchups as wins_count' => $count(MatchFormat::Singles, true),
            'allMatchups as losses_count' => $count(MatchFormat::Singles, false),
            'allMatchups as doubles_wins_count' => $count(MatchFormat::Doubles, true),
            'allMatchups as doubles_losses_count' => $count(MatchFormat::Doubles, false),
        ]);
    }
}
