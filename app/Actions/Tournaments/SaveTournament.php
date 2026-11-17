<?php

namespace App\Actions\Tournaments;

use App\Enums\MatchFormat;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 儲存賽事與底下所有對戰。對戰與團體對決每次整批重建（照片不動），
 * 表單送來的順序就是顯示順序。
 */
class SaveTournament
{
    /**
     * @param  array<string, mixed>  $data  TournamentRequest 驗證過的資料
     */
    public function handle(User $user, array $data, ?Tournament $tournament = null): Tournament
    {
        return DB::transaction(function () use ($user, $data, $tournament) {
            $tournament ??= new Tournament;
            $tournament->user()->associate($user);
            $tournament->fill([
                'title' => $data['title'],
                'starts_on' => $data['starts_on'],
                'ends_on' => ($data['ends_on'] ?? null) === $data['starts_on'] ? null : ($data['ends_on'] ?? null),
                'venue' => $data['venue'] ?? null,
                'category' => $data['category'],
                'result_label' => $data['result_label'] ?? null,
                'summary' => $data['summary'] ?? null,
                'is_public' => (bool) $data['is_public'],
            ]);
            $tournament->save();

            $tournament->allMatchups()->delete();
            $tournament->teamTies()->delete();

            /** @var list<array<string, mixed>> $matchups */
            $matchups = $data['matchups'];
            foreach ($matchups as $index => $match) {
                $tournament->allMatchups()->create([
                    ...$this->matchAttributes($match),
                    'involves_owner' => true,
                    'sort_order' => $index,
                ]);
            }

            /** @var list<array<string, mixed>> $ties */
            $ties = $data['team_ties'];
            foreach ($ties as $index => $tieData) {
                $this->createTeamTie($tournament, $tieData, $index);
            }

            return $tournament;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createTeamTie(Tournament $tournament, array $data, int $sortOrder): void
    {
        /** @var list<array<string, mixed>> $rubbers */
        $rubbers = $data['rubbers'];
        $manual = (bool) $data['points_manual'];

        $tie = $tournament->teamTies()->create([
            'opponent_team' => $data['opponent_team'],
            'stage' => $data['stage'] ?? null,
            'points_manual' => $manual,
            'our_points' => $manual ? $data['our_points'] : $this->countRubbers($rubbers, won: true),
            'their_points' => $manual ? $data['their_points'] : $this->countRubbers($rubbers, won: false),
            'notes' => $data['notes'] ?? null,
            'sort_order' => $sortOrder,
        ]);

        foreach ($rubbers as $index => $rubber) {
            $tournament->allMatchups()->create([
                ...$this->matchAttributes($rubber),
                'team_tie_id' => $tie->id,
                'rubber_no' => $rubber['rubber_no'],
                'involves_owner' => (bool) $rubber['involves_owner'],
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rubbers
     */
    private function countRubbers(array $rubbers, bool $won): int
    {
        return count(array_filter(
            $rubbers,
            fn (array $rubber) => ((int) $rubber['our_games'] > (int) $rubber['their_games']) === $won,
        ));
    }

    /**
     * @param  array<string, mixed>  $match
     * @return array<string, mixed>
     */
    private function matchAttributes(array $match): array
    {
        /** @var list<array{0: int|string, 1: int|string}> $games */
        $games = $match['game_scores'];
        /** @var list<string> $styles */
        $styles = $match['play_styles'];

        return [
            'format' => MatchFormat::from($match['format']),
            'stage' => $match['stage'] ?? null,
            'teammates' => $match['teammates'] ?? null,
            'opponent_name' => trim($match['opponent_name']),
            'play_styles' => $styles === [] ? null : array_values(array_unique($styles)),
            'our_games' => $match['our_games'],
            'their_games' => $match['their_games'],
            'game_scores' => $games === [] ? null : array_map(fn (array $g) => [(int) $g[0], (int) $g[1]], $games),
            'notes' => $match['notes'] ?? null,
        ];
    }
}
