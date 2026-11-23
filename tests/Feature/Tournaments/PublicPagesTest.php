<?php

use App\Actions\Tournaments\SaveTournament;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tournaments\TournamentPayload;

uses(RefreshDatabase::class);

require_once __DIR__.'/TournamentTestHelpers.php';

function seedPlayer(): User
{
    $user = User::factory()->create(['username' => 'ace']);
    $save = app(SaveTournament::class);

    // 公開個人賽：贏王小明、輸李大華
    $save->handle($user, TournamentPayload::make([
        'title' => '球館月賽',
        'starts_on' => '2026-09-06',
        'matchups' => [
            TournamentPayload::match(),
            TournamentPayload::match(['opponent_name' => '李大華', 'our_games' => 1, 'their_games' => 3, 'game_scores' => []]),
        ],
    ]));

    // 公開團體賽：本人贏王小明一點；隊友輸的那點不算個人戰績
    $save->handle($user, TournamentPayload::make([
        'title' => '大專盃團體賽',
        'starts_on' => '2025-04-10',
        'matchups' => [],
        'team_ties' => [[
            'opponent_team' => '台大電機', 'stage' => null, 'points_manual' => false,
            'our_points' => null, 'their_points' => null, 'notes' => null,
            'rubbers' => [
                TournamentPayload::rubber(1, ['involves_owner' => false, 'teammates' => '隊友', 'opponent_name' => '路人', 'our_games' => 0, 'their_games' => 3]),
                TournamentPayload::rubber(2),
            ],
        ]],
    ]));

    // 私人賽事：不出現在公開頁、不計入統計
    $save->handle($user, TournamentPayload::make([
        'title' => '私人練習賽',
        'is_public' => false,
        'matchups' => [TournamentPayload::match(['opponent_name' => '王小明', 'our_games' => 0, 'their_games' => 3, 'game_scores' => []])],
    ]));

    return $user;
}

test('the player page shows public tournaments and career stats', function () {
    seedPlayer();

    $this->get('/@ace')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Player')
            ->where('player.username', 'ace')
            ->where('stats.tournaments', 2)
            ->where('stats.singles.matches', 3)
            ->where('stats.singles.wins', 2)
            ->where('stats.singles.losses', 1)
            ->where('stats.singles.win_rate', 66.7)
            ->where('stats.doubles.matches', 0)
            ->has('tournaments.data', 2)
            ->where('tournaments.data.0.title', '球館月賽')
            ->where('tournaments.data.0.wins', 1)
            ->where('tournaments.data.0.losses', 1)
            ->where('frequentOpponents.0.name', '王小明')
            ->where('frequentOpponents.0.wins', 2)
            ->where('years', [2026, 2025]));
});

test('the username in the url is case insensitive', function () {
    seedPlayer();

    $this->get('/@ACE')->assertOk();
    $this->get('/@nobody')->assertNotFound();
});

test('the player page can be filtered', function (array $query, array $titles) {
    seedPlayer();

    $this->get(route('players.show', ['user' => 'ace', ...$query]))
        ->assertInertia(fn ($page) => $page
            ->where('tournaments.data', fn ($data) => collect($data)->pluck('title')->all() === $titles));
})->with([
    'year' => [['year' => 2025], ['大專盃團體賽']],
    'keyword in title' => [['q' => '月賽'], ['球館月賽']],
    'keyword in opponent' => [['q' => '李大'], ['球館月賽']],
    'keyword in team' => [['q' => '電機'], ['大專盃團體賽']],
    'like wildcards are escaped' => [['q' => '%'], []],
]);

test('head to head shows the record against one opponent', function () {
    seedPlayer();

    $this->get(route('players.show', ['user' => 'ace', 'opponent' => '王小明']))
        ->assertInertia(fn ($page) => $page
            ->where('headToHead.opponent', '王小明')
            ->where('headToHead.wins', 2)
            ->where('headToHead.losses', 0)
            ->has('headToHead.matches', 2)
            ->has('tournaments.data', 2));
});

test('a public tournament page is visible to everyone', function () {
    $user = seedPlayer();
    $tournament = Tournament::where('title', '球館月賽')->sole();

    $this->get(route('tournaments.show', ['user' => 'ace', 'tournament' => $tournament]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Tournament')
            ->where('canEdit', false)
            ->has('tournament.matchups', 2)
            ->where('tournament.summary_html', "<h2>心得</h2>\n<p>發球太保守</p>\n"));
});

test('summary markdown cannot inject html', function () {
    $user = User::factory()->create(['username' => 'ace']);
    $tournament = app(SaveTournament::class)->handle($user, TournamentPayload::make([
        'summary' => '<script>alert(1)</script> [x](javascript:alert(1))',
    ]));

    $this->get(route('tournaments.show', ['user' => 'ace', 'tournament' => $tournament]))
        ->assertInertia(fn ($page) => $page
            ->where('tournament.summary_html', fn (string $html) => ! str_contains($html, '<script') && ! str_contains($html, 'href="javascript')));
});

test('a private tournament is only visible to its owner', function () {
    $user = seedPlayer();
    $tournament = Tournament::where('title', '私人練習賽')->sole();
    $url = route('tournaments.show', ['user' => 'ace', 'tournament' => $tournament]);

    $this->get($url)->assertNotFound();
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->actingAs($user)->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('canEdit', true));
});

test('a tournament url must match its owner', function () {
    seedPlayer();
    User::factory()->create(['username' => 'other']);
    $tournament = Tournament::where('title', '球館月賽')->sole();

    $this->get(route('tournaments.show', ['user' => 'other', 'tournament' => $tournament]))->assertNotFound();
});

test('the home page does not list anyone\'s tournaments', function () {
    seedPlayer();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Home')
            ->missing('latestTournaments'));
});

function addDoubles(User $user): void
{
    app(SaveTournament::class)->handle($user, TournamentPayload::make([
        'title' => '雙打邀請賽',
        'starts_on' => '2026-10-01',
        'matchups' => [
            TournamentPayload::match([
                'format' => 'doubles', 'teammates' => '搭檔', 'opponent_name' => '王小明',
                'opponent_hand' => 'right', 'opponent_grip' => null, 'opponent_backhand' => 'long_pips', 'our_games' => 0, 'their_games' => 3, 'game_scores' => [],
            ]),
            // 沒打完的雙打：不列入戰績
            TournamentPayload::match([
                'format' => 'doubles', 'teammates' => '搭檔', 'opponent_name' => '丁 / 戊',
                'our_games' => 1, 'their_games' => 1, 'game_scores' => [],
            ]),
            TournamentPayload::match([
                'format' => 'doubles', 'teammates' => '搭檔', 'opponent_name' => '甲 / 乙',
                'opponent_hand' => null, 'opponent_grip' => null, 'opponent_forehand' => null, 'opponent_backhand' => null, 'game_scores' => [],
            ]),
            TournamentPayload::match([
                'format' => 'doubles', 'teammates' => '搭檔', 'opponent_name' => '王小明 / 丙',
                // 第二位對手反手長顆
                'second_opponent_backhand' => 'long_pips',
                'opponent_hand' => null, 'opponent_grip' => null, 'opponent_forehand' => null, 'opponent_backhand' => null, 'our_games' => 2, 'their_games' => 3, 'game_scores' => [],
            ]),
        ],
    ]));
}

test('singles and doubles are counted separately everywhere', function () {
    $user = seedPlayer();
    addDoubles($user);

    $this->get('/@ace')
        ->assertInertia(fn ($page) => $page
            ->where('stats.tournaments', 3)
            ->where('stats.singles.matches', 3)
            ->where('stats.singles.wins', 2)
            ->where('stats.singles.games_won', 7)
            ->where('stats.singles.games_lost', 5)
            ->where('stats.doubles.matches', 3)
            ->where('stats.doubles.wins', 1)
            ->where('stats.doubles.games_won', 5)
            ->where('stats.doubles.games_lost', 7)
            ->where('statsOptions.stages', ['八強'])
            // 賽事卡片：單打、雙打勝敗分開
            ->where('tournaments.data.0.title', '雙打邀請賽')
            ->where('tournaments.data.0.wins', 0)
            ->where('tournaments.data.0.losses', 0)
            ->where('tournaments.data.0.doubles_wins', 1)
            ->where('tournaments.data.0.doubles_losses', 2)
            // 常交手只看單打：雙打碰到王小明的那場不算
            ->where('frequentOpponents.0.name', '王小明')
            ->where('frequentOpponents.0.matches', 2));

    // 交手紀錄只看單打
    $this->get(route('players.show', ['user' => 'ace', 'opponent' => '王小明']))
        ->assertInertia(fn ($page) => $page
            ->where('headToHead.wins', 2)
            ->where('headToHead.losses', 0)
            ->has('headToHead.matches', 2));
});

test('the win rate is recalculated for each filter', function (array $stats, array $singles, array $doubles) {
    $user = seedPlayer();
    addDoubles($user);

    $this->get(route('players.show', ['user' => 'ace', 'stats' => $stats]))
        ->assertInertia(fn ($page) => $page
            ->where('stats.singles.matches', $singles[0])
            ->where('stats.singles.wins', $singles[1])
            ->where('stats.doubles.matches', $doubles[0])
            ->where('stats.doubles.wins', $doubles[1])
            ->where('stats.singles.win_rate', fn ($rate) => $singles[0] > 0 ? $rate == round($singles[1] / $singles[0] * 100, 1) : $rate === null)
            // 統計條件不影響賽事列表
            ->has('tournaments.data', 3));
})->with([
    'no filter' => [[], [3, 2], [3, 1]],
    'individual events' => [['source' => 'individual'], [2, 1], [3, 1]],
    'team rubbers' => [['source' => 'team'], [1, 1], [0, 0]],
    'year' => [['year' => 2025], [1, 1], [0, 0]],
    'stage' => [['stage' => '八強'], [2, 1], [3, 1]],
    // 雙打任一位對手符合就算
    'backhand rubber' => [['play_style' => 'backhand:long_pips'], [0, 0], [2, 0]],
    'left-handed' => [['play_style' => 'hand:left'], [3, 2], [0, 0]],
    'penhold' => [['play_style' => 'grip:penhold'], [3, 2], [0, 0]],
    'opponent keyword' => [['opponent' => '王'], [2, 2], [2, 0]],
    'nothing matches' => [['opponent' => '沒有這個人'], [0, 0], [0, 0]],
    'unknown values are ignored' => [['source' => 'x', 'play_style' => 'backhand:x'], [3, 2], [3, 1]],
]);
