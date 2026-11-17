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
        'category' => 'team',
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
            ->where('stats.matches', 3)
            ->where('stats.wins', 2)
            ->where('stats.losses', 1)
            ->where('stats.win_rate', 66.7)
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
    'category' => [['category' => 'team'], ['大專盃團體賽']],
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

test('the home page lists only public tournaments', function () {
    seedPlayer();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Home')
            ->has('latestTournaments', 2)
            ->where('latestTournaments.0.user.username', 'ace'));
});
