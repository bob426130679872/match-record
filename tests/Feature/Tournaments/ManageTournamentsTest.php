<?php

use App\Models\Matchup;
use App\Models\TeamTie;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tournaments\TournamentPayload;

uses(RefreshDatabase::class);

require_once __DIR__.'/TournamentTestHelpers.php';

test('guests cannot open the create form', function () {
    $this->get(route('tournaments.create'))->assertRedirect(route('login'));
});

test('a user can create a tournament with individual matches', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make());

    $tournament = Tournament::sole();
    $response->assertRedirect(route('tournaments.edit', $tournament));

    expect($tournament->user_id)->toBe($user->id)
        ->and($tournament->title)->toBe('115 年大專盃');

    $match = Matchup::sole();
    expect($match->opponent_name)->toBe('王小明')
        ->and($match->play_styles)->toBe(['left', 'penhold'])
        ->and($match->game_scores)->toBe([[11, 8], [9, 11], [11, 6], [11, 7]])
        ->and($match->involves_owner)->toBeTrue()
        ->and($match->won())->toBeTrue();
});

test('team tie points are summed from rubbers unless entered manually', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'category' => 'team',
        'matchups' => [],
        'team_ties' => [
            [
                'opponent_team' => '台大電機',
                'stage' => '預賽',
                'points_manual' => false,
                'our_points' => null,
                'their_points' => null,
                'notes' => '抓對方第二單打成功',
                'rubbers' => [
                    TournamentPayload::rubber(1, ['involves_owner' => false, 'teammates' => '陳大文', 'our_games' => 0, 'their_games' => 3]),
                    TournamentPayload::rubber(2),
                    TournamentPayload::rubber(3, ['format' => 'doubles', 'teammates' => '陳大文', 'opponent_name' => '林 / 張']),
                ],
            ],
            [
                'opponent_team' => '清大',
                'stage' => null,
                'points_manual' => true,
                'our_points' => 3,
                'their_points' => 2,
                'notes' => null,
                'rubbers' => [TournamentPayload::rubber(5)],
            ],
        ],
    ]))->assertSessionHasNoErrors();

    [$auto, $manual] = TeamTie::orderBy('sort_order')->get();

    expect([$auto->our_points, $auto->their_points])->toBe([2, 1])
        ->and([$manual->our_points, $manual->their_points])->toBe([3, 2])
        ->and($auto->rubbers()->count())->toBe(3)
        ->and(Matchup::where('involves_owner', false)->sole()->teammates)->toBe('陳大文');
});

test('invalid scores are rejected', function (array $payload, string $errorKey) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tournaments.store'), TournamentPayload::make($payload))
        ->assertSessionHasErrors($errorKey);

    expect(Tournament::count())->toBe(0);
})->with([
    'drawn match' => [['matchups' => [TournamentPayload::match(['our_games' => 2, 'their_games' => 2, 'game_scores' => []])]], 'matchups.0.our_games'],
    'impossible game' => [['matchups' => [TournamentPayload::match(['game_scores' => [[11, 10], [9, 11], [11, 6], [11, 7]]])]], 'matchups.0.our_games'],
    'unknown play style' => [['matchups' => [TournamentPayload::match(['play_styles' => ['magic']])]], 'matchups.0.play_styles.0'],
    'missing opponent' => [['matchups' => [TournamentPayload::match(['opponent_name' => ''])]], 'matchups.0.opponent_name'],
    'end before start' => [['ends_on' => '2026-04-01'], 'ends_on'],
    'teammate rubber without player' => [['team_ties' => [[
        'opponent_team' => 'A', 'stage' => null, 'points_manual' => false, 'our_points' => null, 'their_points' => null, 'notes' => null,
        'rubbers' => [TournamentPayload::rubber(1, ['involves_owner' => false, 'teammates' => null])],
    ]]], 'team_ties.0.rubbers.0.teammates'],
    'duplicate rubber numbers' => [['team_ties' => [[
        'opponent_team' => 'A', 'stage' => null, 'points_manual' => false, 'our_points' => null, 'their_points' => null, 'notes' => null,
        'rubbers' => [TournamentPayload::rubber(1), TournamentPayload::rubber(1)],
    ]]], 'team_ties.0.rubbers'],
    'auto points without rubbers' => [['team_ties' => [[
        'opponent_team' => 'A', 'stage' => null, 'points_manual' => false, 'our_points' => null, 'their_points' => null, 'notes' => null,
        'rubbers' => [],
    ]]], 'team_ties.0.our_points'],
]);

test('the same play style can be used in several matches and duplicates are dropped', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'matchups' => [
            TournamentPayload::match(['play_styles' => ['right', 'right', 'chopper']]),
            TournamentPayload::match(['play_styles' => ['right']]),
        ],
    ]))->assertSessionHasNoErrors();

    expect(Matchup::orderBy('sort_order')->pluck('play_styles')->all())->toBe([['right', 'chopper'], ['right']]);
});

test('updating replaces the matches', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'matchups' => [TournamentPayload::match(), TournamentPayload::match(['opponent_name' => '李大華'])],
    ]));
    $tournament = Tournament::sole();

    $this->actingAs($user)
        ->put(route('tournaments.update', $tournament), TournamentPayload::make([
            'title' => '改過的名稱',
            'is_public' => false,
            'matchups' => [TournamentPayload::match(['opponent_name' => '張三', 'our_games' => 0, 'their_games' => 3, 'game_scores' => []])],
        ]))
        ->assertRedirect(route('tournaments.edit', $tournament));

    $tournament->refresh();
    expect($tournament->title)->toBe('改過的名稱')
        ->and($tournament->is_public)->toBeFalse()
        ->and(Matchup::pluck('opponent_name')->all())->toBe(['張三']);
});

test('other users cannot edit, update or delete a tournament', function () {
    $tournament = Tournament::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('tournaments.edit', $tournament))->assertForbidden();
    $this->actingAs($other)->put(route('tournaments.update', $tournament), TournamentPayload::make())->assertForbidden();
    $this->actingAs($other)->delete(route('tournaments.destroy', $tournament))->assertForbidden();

    expect($tournament->fresh())->not->toBeNull();
});

test('the owner can delete a tournament', function () {
    $tournament = Tournament::factory()->create();

    $this->actingAs($tournament->user)
        ->delete(route('tournaments.destroy', $tournament))
        ->assertRedirect(route('dashboard'));

    expect(Tournament::count())->toBe(0);
});

test('the dashboard lists private tournaments too', function () {
    $user = User::factory()->create();
    Tournament::factory()->for($user)->create(['title' => '公開賽']);
    Tournament::factory()->for($user)->private()->create(['title' => '私人練習賽']);
    Tournament::factory()->create(['title' => '別人的賽事']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('tournaments', 2));
});
