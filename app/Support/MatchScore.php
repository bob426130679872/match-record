<?php

namespace App\Support;

/**
 * 桌球比分規則：大比分不能平手、最多七戰四勝；逐局小分要和大比分一致，
 * 每局先到 11 分且領先 2 分（10 平後要剛好領先 2 分）。
 */
class MatchScore
{
    public const int MAX_GAMES_TO_WIN = 4;

    /**
     * 檢查一場比分，正確回傳 null，否則回傳錯誤訊息。
     *
     * @param  list<array{0: int, 1: int}>  $gameScores
     */
    public static function error(int $ourGames, int $theirGames, array $gameScores = []): ?string
    {
        if ($ourGames === $theirGames) {
            return '大比分不能平手。';
        }

        if (max($ourGames, $theirGames) > self::MAX_GAMES_TO_WIN) {
            return '大比分最多到 '.self::MAX_GAMES_TO_WIN.' 局（七戰四勝）。';
        }

        if ($gameScores === []) {
            return null;
        }

        if (count($gameScores) !== $ourGames + $theirGames) {
            return '逐局小分的局數要和大比分一致（'.$ourGames.' : '.$theirGames.' 共 '.($ourGames + $theirGames).' 局）。';
        }

        $won = 0;
        foreach ($gameScores as $index => [$ours, $theirs]) {
            if (! self::isValidGame($ours, $theirs)) {
                return '第 '.($index + 1).' 局 '.$ours.'-'.$theirs.' 不是有效比分：要先到 11 分且領先 2 分。';
            }
            $won += $ours > $theirs ? 1 : 0;
        }

        if ($won !== $ourGames) {
            return '逐局小分算出來是 '.$won.' : '.(count($gameScores) - $won).'，和大比分不一致。';
        }

        return null;
    }

    public static function isValidGame(int $ours, int $theirs): bool
    {
        $winner = max($ours, $theirs);
        $loser = min($ours, $theirs);

        if ($winner < 11 || $winner - $loser < 2) {
            return false;
        }

        // 超過 11 分代表打到 deuce，只能剛好贏 2 分
        return $winner === 11 || $winner - $loser === 2;
    }
}
