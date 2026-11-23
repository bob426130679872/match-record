<?php

use App\Support\MatchScore;

it('accepts valid match scores', function (int $ours, int $theirs, array $games) {
    expect(MatchScore::error($ours, $theirs, $games))->toBeNull();
})->with([
    'best of 5 without details' => [3, 1, []],
    'best of 3' => [2, 0, [[11, 5], [11, 9]]],
    'with deuce' => [3, 1, [[11, 8], [9, 11], [14, 12], [11, 7]]],
    'loss' => [1, 3, [[11, 9], [5, 11], [10, 12], [8, 11]]],
    // 平手代表比賽沒打完
    'unfinished' => [1, 1, [[11, 5], [7, 11]]],
    'unfinished before the first game ends' => [0, 0, []],
    'best of 7' => [4, 3, [[11, 1], [1, 11], [11, 1], [1, 11], [11, 1], [1, 11], [11, 1]]],
]);

it('rejects invalid match scores', function (int $ours, int $theirs, array $games, string $message) {
    expect(MatchScore::error($ours, $theirs, $games))->toContain($message);
})->with([
    'more than 4 games' => [5, 0, [], '最多'],
    'game count mismatch' => [3, 1, [[11, 8], [11, 6], [11, 7]], '局數'],
    'game below 11' => [3, 0, [[11, 8], [10, 8], [11, 2]], '第 2 局'],
    'margin of 1' => [3, 0, [[11, 10], [11, 8], [11, 2]], '第 1 局'],
    'deuce won by 3' => [3, 0, [[11, 8], [15, 12], [11, 2]], '第 2 局'],
    'games disagree with score' => [3, 1, [[8, 11], [11, 9], [6, 11], [11, 7]], '不一致'],
]);
