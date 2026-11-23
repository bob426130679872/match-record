<?php

namespace Tests\Feature\Tournaments;

/**
 * 表單送出的資料，預設是一場有效的個人賽。
 */
class TournamentPayload
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function make(array $overrides = []): array
    {
        return [
            'title' => '115 年大專盃',
            'starts_on' => '2026-04-10',
            'ends_on' => null,
            'venue' => '新莊體育館',
            'entries' => [self::entry()],
            'summary' => "## 心得\n\n發球太保守",
            'is_public' => true,
            'matchups' => [self::match()],
            'team_ties' => [],
            ...$overrides,
        ];
    }

    /**
     * 一個參賽項目（預設 key 1、大專男單、八強）。
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function entry(array $overrides = []): array
    {
        return [
            'key' => 1,
            'name' => '大專男單',
            'team_name' => null,
            'result' => '八強',
            'tags' => [],
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function match(array $overrides = []): array
    {
        return [
            'format' => 'singles',
            'stage' => '八強',
            'teammates' => null,
            'opponent_name' => '王小明',
            'opponent_hand' => 'left',
            'opponent_grip' => 'penhold',
            'opponent_forehand' => 'inverted',
            'opponent_backhand' => 'short_pips',
            'our_games' => 3,
            'their_games' => 1,
            'game_scores' => [[11, 8], [9, 11], [11, 6], [11, 7]],
            'notes' => null,
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function rubber(int $no, array $overrides = []): array
    {
        return [
            ...self::match(['stage' => null, 'game_scores' => []]),
            'rubber_no' => $no,
            'involves_owner' => true,
            ...$overrides,
        ];
    }
}
