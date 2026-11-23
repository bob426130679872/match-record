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
        ->and([$match->opponent_hand, $match->opponent_grip, $match->opponent_forehand, $match->opponent_backhand])->toBe(['left', 'penhold', 'inverted', 'short_pips'])
        ->and($match->game_scores)->toBe([[11, 8], [9, 11], [11, 6], [11, 7]])
        ->and($match->involves_owner)->toBeTrue()
        ->and($match->won)->toBeTrue();
});

test('team tie points are summed from rubbers unless entered manually', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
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
    'impossible game' => [['matchups' => [TournamentPayload::match(['game_scores' => [[11, 10], [9, 11], [11, 6], [11, 7]]])]], 'matchups.0.our_games'],
    'end before start' => [['ends_on' => '2026-04-01'], 'ends_on'],
    'duplicate rubber numbers' => [['team_ties' => [[
        'opponent_team' => 'A', 'stage' => null, 'points_manual' => false, 'our_points' => null, 'their_points' => null, 'notes' => null,
        'rubbers' => [TournamentPayload::rubber(1), TournamentPayload::rubber(1)],
    ]]], 'team_ties.0.rubbers'],
    'auto points without rubbers' => [['team_ties' => [[
        'opponent_team' => 'A', 'stage' => null, 'points_manual' => false, 'our_points' => null, 'their_points' => null, 'notes' => null,
        'rubbers' => [],
    ]]], 'team_ties.0.our_points'],
]);

test('opponent play style keeps a preset or custom rubber per side', function () {
    $user = User::factory()->create(['username' => 'bob']);

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'is_public' => true,
        'matchups' => [
            TournamentPayload::match(['opponent_hand' => 'right', 'opponent_grip' => 'shakehand', 'opponent_forehand' => 'medium_pips', 'opponent_backhand' => '表膠']),
            TournamentPayload::match(['opponent_hand' => null, 'opponent_grip' => 'other', 'opponent_forehand' => null, 'opponent_backhand' => 'anti']),
        ],
    ]))->assertSessionHasNoErrors();

    [$first, $second] = Matchup::orderBy('sort_order')->get();
    expect([$first->opponent_hand, $first->opponent_forehand, $first->opponent_backhand])->toBe(['right', 'medium_pips', '表膠'])
        ->and([$second->opponent_hand, $second->opponent_forehand])->toBe([null, null]);

    $this->get('/@bob/tournaments/'.Tournament::sole()->id)
        ->assertInertia(fn ($page) => $page
            ->where('tournament.matchups.0.play_style_labels', ['右手', '橫板', '正手中顆', '反手表膠'])
            ->where('tournament.matchups.1.play_style_labels', ['其他持拍', '反手Anti'])
            ->etc());
});

test('an unknown hand or an overlong custom rubber is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'matchups' => [TournamentPayload::match(['opponent_hand' => 'both', 'opponent_grip' => 'seemiller', 'opponent_forehand' => str_repeat('長', 31)])],
    ]))->assertSessionHasErrors(['matchups.0.opponent_hand', 'matchups.0.opponent_grip', 'matchups.0.opponent_forehand']);
});

test('each doubles opponent has their own play style', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'matchups' => [
            TournamentPayload::match([
                'format' => 'doubles', 'teammates' => '搭檔', 'opponent_name' => '甲 / 乙',
                'second_opponent_hand' => 'left', 'second_opponent_backhand' => 'long_pips',
            ]),
            // 單打沒有第二位對手，送了也不存
            TournamentPayload::match(['second_opponent_hand' => 'left']),
        ],
    ]))->assertSessionHasNoErrors();

    [$doubles, $singles] = Matchup::orderBy('sort_order')->get()->all();
    expect([$doubles->opponent_hand, $doubles->second_opponent_hand, $doubles->second_opponent_backhand])->toBe(['left', 'left', 'long_pips'])
        ->and($singles->second_opponent_hand)->toBeNull();

    $this->actingAs($user)->get(route('tournaments.edit', $doubles->tournament_id))
        ->assertInertia(fn ($page) => $page
            ->where('tournament.matchups.0.second_opponent_backhand', 'long_pips')
            ->where('tournament.matchups.0.second_play_style_labels', ['左手', '反手長顆']));
});

test('the second opponent play style is validated like the first', function () {
    $this->actingAs(User::factory()->create())->post(route('tournaments.store'), TournamentPayload::make([
        'matchups' => [TournamentPayload::match([
            'format' => 'doubles', 'teammates' => '搭檔', 'second_opponent_hand' => 'both', 'second_opponent_forehand' => str_repeat('長', 31),
        ])],
    ]))->assertSessionHasErrors(['matchups.0.second_opponent_hand', 'matchups.0.second_opponent_forehand']);
});

test('a drawn score is saved as an unfinished match without a result', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'matchups' => [TournamentPayload::match(['our_games' => 1, 'their_games' => 1, 'game_scores' => [[11, 5], [7, 11]]])],
        'team_ties' => [[
            'opponent_team' => '對手隊', 'stage' => null, 'points_manual' => false, 'our_points' => null, 'their_points' => null, 'notes' => null,
            'rubbers' => [
                TournamentPayload::rubber(1, ['our_games' => 3, 'their_games' => 0]),
                // 沒打完的點不算任何一邊的分
                TournamentPayload::rubber(2, ['our_games' => 2, 'their_games' => 2]),
            ],
        ]],
    ]))->assertSessionHasNoErrors();

    $match = Matchup::whereNull('team_tie_id')->sole();
    expect([$match->our_games, $match->their_games, $match->won])->toBe([1, 1, null]);

    $tie = TeamTie::sole();
    expect([$tie->our_points, $tie->their_points])->toBe([1, 0]);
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

test('a match can be recorded with only the result when the score is unknown', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'matchups' => [
            TournamentPayload::match(['our_games' => null, 'their_games' => null, 'won' => false, 'game_scores' => []]),
        ],
        'team_ties' => [[
            'opponent_team' => '台大',
            'stage' => null,
            'points_manual' => false,
            'our_points' => null,
            'their_points' => null,
            'notes' => null,
            'rubbers' => [
                TournamentPayload::rubber(1, ['our_games' => null, 'their_games' => null, 'won' => true, 'game_scores' => []]),
                TournamentPayload::rubber(2, ['our_games' => null, 'their_games' => null, 'won' => true, 'game_scores' => []]),
                TournamentPayload::rubber(3, ['our_games' => 0, 'their_games' => 3, 'won' => true, 'game_scores' => []]),
            ],
        ]],
    ]))->assertSessionHasNoErrors();

    $individual = Matchup::whereNull('team_tie_id')->sole();
    $tie = TeamTie::sole();

    expect($individual->our_games)->toBeNull()
        ->and($individual->won)->toBeFalse()
        // 有局數時以局數為準，忽略送來的 won
        ->and(Matchup::where('rubber_no', 3)->sole()->won)->toBeFalse()
        ->and([$tie->our_points, $tie->their_points])->toBe([2, 1]);
});

test('an unknown score needs a result and cannot have game scores', function (array $match, string $errorKey) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tournaments.store'), TournamentPayload::make(['matchups' => [TournamentPayload::match($match)]]))
        ->assertSessionHasErrors($errorKey);
})->with([
    'half a score' => [['our_games' => 3, 'their_games' => null, 'won' => true, 'game_scores' => []], 'matchups.0.their_games'],
    'game scores without score' => [['our_games' => null, 'their_games' => null, 'won' => true], 'matchups.0.our_games'],
]);

test('a malformed request without entries is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make(['entries' => null]))
        ->assertSessionHasErrors('entries');
});

test('with a single entry, matches without an entry are filed under it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'entries' => [TournamentPayload::entry(['name' => '社會團體', 'team_name' => '不悅的黃悅', 'result' => '冠軍'])],
        'matchups' => [TournamentPayload::match(['entry_key' => null])],
        'team_ties' => [[
            'opponent_team' => '誠合順營造', 'stage' => '決賽', 'points_manual' => false,
            'our_points' => null, 'their_points' => null, 'notes' => null,
            'rubbers' => [TournamentPayload::rubber(1)],
        ]],
    ]))->assertSessionHasNoErrors();

    $entry = Tournament::sole()->entries()->sole();

    expect([$entry->name, $entry->team_name, $entry->result])->toBe(['社會團體', '不悅的黃悅', '冠軍'])
        ->and(Matchup::pluck('tournament_entry_id')->unique()->all())->toBe([$entry->id])
        ->and(TeamTie::sole()->tournament_entry_id)->toBe($entry->id);
});

test('a blank rubber is kept as unrecorded and left out of every record', function () {
    $user = User::factory()->create(['username' => 'bob']);
    $blank = TournamentPayload::rubber(2, [
        'opponent_name' => null, 'teammates' => null, 'stage' => null,
        'opponent_hand' => null, 'opponent_grip' => null, 'opponent_forehand' => null, 'opponent_backhand' => null,
        'our_games' => null, 'their_games' => null, 'won' => null, 'game_scores' => [], 'notes' => null,
    ]);

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'is_public' => true,
        'matchups' => [],
        'team_ties' => [[
            'opponent_team' => '郵局',
            'stage' => '決賽',
            'points_manual' => false,
            'our_points' => null,
            'their_points' => null,
            'notes' => null,
            'rubbers' => [TournamentPayload::rubber(1), $blank, ['rubber_no' => 3] + $blank],
        ]],
    ]))->assertSessionHasNoErrors();

    $tie = TeamTie::sole();
    $unrecorded = Matchup::whereNull('won')->get();

    expect($tie->rubbers()->count())->toBe(3)
        ->and([$tie->our_points, $tie->their_points])->toBe([1, 0])
        ->and($unrecorded)->toHaveCount(2)
        ->and($unrecorded->pluck('opponent_name')->filter()->all())->toBe([]);

    $this->get('/@bob')->assertInertia(fn ($page) => $page
        ->where('stats.singles.matches', 1)
        ->where('stats.singles.wins', 1)
        ->etc());
});

test('a rubber can be saved with only some details and is counted only with a result', function () {
    $user = User::factory()->create(['username' => 'bob']);

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'is_public' => true,
        'matchups' => [],
        'team_ties' => [[
            'opponent_team' => '郵局',
            'stage' => null,
            'points_manual' => true,
            'our_points' => 3,
            'their_points' => 1,
            'notes' => null,
            'rubbers' => [
                // 只記得我方派誰
                TournamentPayload::rubber(2, [
                    'involves_owner' => false, 'teammates' => '林宜慧', 'opponent_name' => null,
                    'our_games' => null, 'their_games' => null, 'won' => null, 'game_scores' => [],
                ]),
                // 記得贏了但不記得對手
                TournamentPayload::rubber(3, [
                    'opponent_name' => null, 'our_games' => null, 'their_games' => null, 'won' => true, 'game_scores' => [],
                ]),
            ],
        ]],
    ]))->assertSessionHasNoErrors();

    expect(Matchup::where('rubber_no', 2)->sole())
        ->teammates->toBe('林宜慧')
        ->opponent_name->toBe('姓名不詳')
        ->won->toBeNull();

    expect(Matchup::where('rubber_no', 3)->sole()->opponent_name)->toBe('姓名不詳');

    $this->get('/@bob')->assertInertia(fn ($page) => $page
        ->where('stats.singles.matches', 1)
        ->where('stats.singles.wins', 1)
        ->where('frequentOpponents', [])
        ->etc());
});

test('a roster is saved without blanks or duplicates and can be cleared', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tournaments.store'), TournamentPayload::make([
            'roster' => ['黃悅', ' 林宜慧 ', '', '黃悅', '小武'],
        ]))
        ->assertSessionHasNoErrors();

    $tournament = Tournament::sole();
    expect($tournament->roster)->toBe(['黃悅', '林宜慧', '小武']);

    $this->get(route('tournaments.edit', $tournament))
        ->assertInertia(fn ($page) => $page->where('tournament.roster', ['黃悅', '林宜慧', '小武'])->etc());

    $this->put(route('tournaments.update', $tournament), TournamentPayload::make([
        'roster' => [],
        'lock_version' => $tournament->lock_version,
    ]))->assertSessionHasNoErrors();

    expect($tournament->fresh()->roster)->toBeNull();
});

test('each team tie keeps its own opponent roster', function () {
    $user = User::factory()->create();
    $tie = fn (string $team, array $roster) => [
        'opponent_team' => $team, 'opponent_roster' => $roster, 'stage' => null, 'points_manual' => false,
        'our_points' => null, 'their_points' => null, 'notes' => null, 'rubbers' => [TournamentPayload::rubber(1, ['opponent_name' => null])],
    ];

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'team_ties' => [$tie('郵局', ['甲', ' 乙 ', '', '甲']), $tie('台電', [])],
    ]))->assertSessionHasNoErrors();

    expect(TeamTie::orderBy('sort_order')->pluck('opponent_roster')->all())->toBe([['甲', '乙'], null]);

    $this->get(route('tournaments.edit', Tournament::sole()))
        ->assertInertia(fn ($page) => $page
            ->where('tournament.team_ties.0.opponent_roster', ['甲', '乙'])
            ->where('tournament.team_ties.1.opponent_roster', []));
});

test('players entered in rubbers are added to the rosters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'roster' => ['阿明'],
        'team_ties' => [[
            'opponent_team' => '郵局', 'opponent_roster' => ['王一'], 'stage' => null, 'points_manual' => false,
            'our_points' => null, 'their_points' => null, 'notes' => null,
            'rubbers' => [
                // 我有出賽的雙打：teammates 是搭檔
                TournamentPayload::rubber(1, ['format' => 'doubles', 'teammates' => '小華', 'opponent_name' => '王一 / 陳二']),
                TournamentPayload::rubber(2, ['involves_owner' => false, 'teammates' => '阿明', 'opponent_name' => '林三']),
                TournamentPayload::rubber(3, ['format' => 'doubles', 'involves_owner' => false, 'teammates' => '大雄 / 小華', 'opponent_name' => null]),
            ],
        ]],
    ]))->assertSessionHasNoErrors();

    expect(Tournament::sole()->roster)->toBe(['阿明', '小華', '大雄'])
        ->and(TeamTie::sole()->opponent_roster)->toBe(['王一', '陳二', '林三']);
});

test('rosters are filled from rubbers even when left empty', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'roster' => [],
        'team_ties' => [[
            'opponent_team' => '郵局', 'opponent_roster' => [], 'stage' => null, 'points_manual' => false,
            'our_points' => null, 'their_points' => null, 'notes' => null,
            'rubbers' => [TournamentPayload::rubber(1, ['involves_owner' => false, 'teammates' => '阿明', 'opponent_name' => '林三'])],
        ]],
    ]))->assertSessionHasNoErrors();

    expect(Tournament::sole()->roster)->toBe(['阿明'])
        ->and(TeamTie::sole()->opponent_roster)->toBe(['林三']);
});

test('opponent roster names are limited in length', function () {
    $this->actingAs(User::factory()->create())->post(route('tournaments.store'), TournamentPayload::make([
        'team_ties' => [[
            'opponent_team' => '郵局', 'opponent_roster' => [str_repeat('長', 51)], 'stage' => null, 'points_manual' => false,
            'our_points' => null, 'their_points' => null, 'notes' => null, 'rubbers' => [TournamentPayload::rubber(1)],
        ]],
    ]))->assertSessionHasErrors('team_ties.0.opponent_roster.0');
});

test('entries keep their own team, result and tags, and matches belong to them', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'entries' => [
            ['key' => 7, 'name' => ' 大專男單 ', 'team_name' => null, 'result' => '季軍', 'tags' => ['大專', '單打', '大專']],
            ['key' => 9, 'name' => '社會團體', 'team_name' => ' 要畢業了沒 ', 'result' => '亞軍', 'tags' => ['社會', ' 團體 ']],
        ],
        'matchups' => [
            TournamentPayload::match(['entry_key' => 7]),
            TournamentPayload::match(['entry_key' => null, 'opponent_name' => '李大華']),
        ],
        'team_ties' => [[
            'entry_key' => 9,
            'opponent_team' => '內湖高工',
            'stage' => '決賽',
            'points_manual' => false,
            'our_points' => null,
            'their_points' => null,
            'notes' => null,
            'rubbers' => [TournamentPayload::rubber(1)],
        ]],
    ]))->assertSessionHasNoErrors();

    $tournament = Tournament::sole();
    [$singles, $team] = $tournament->entries()->with('tags')->get();

    expect([$singles->name, $singles->team_name, $singles->result])->toBe(['大專男單', null, '季軍'])
        ->and($singles->tags->pluck('name')->all())->toBe(['單打', '大專'])
        ->and([$team->team_name, $team->tags->pluck('name')->all()])->toBe(['要畢業了沒', ['團體', '社會']])
        ->and(Matchup::whereNull('team_tie_id')->orderBy('sort_order')->pluck('tournament_entry_id')->all())->toBe([$singles->id, null])
        ->and(TeamTie::sole()->tournament_entry_id)->toBe($team->id)
        ->and(TeamTie::sole()->rubbers()->sole()->tournament_entry_id)->toBe($team->id)
        ->and($user->tags()->pluck('name')->all())->toBe(['單打', '團體', '大專', '社會']);

    $this->get(route('tournaments.show', [$user->username, $tournament]))
        ->assertInertia(fn ($page) => $page
            ->where('tournament.entries.1.team_name', '要畢業了沒')
            ->where('tournament.entries.0.tags', ['單打', '大專'])
            ->where('tournament.matchups.0.entry_id', $singles->id)
            ->where('tournament.team_ties.0.entry_id', $team->id));
});

test('tags stay in the owner\'s library after entries are removed and are offered in the form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'entries' => [['key' => 1, 'name' => '社會單打', 'team_name' => null, 'result' => null, 'tags' => ['社會']]],
    ]))->assertSessionHasNoErrors();

    $tournament = Tournament::sole();
    $this->actingAs($user)->put(route('tournaments.update', $tournament), TournamentPayload::make([
        'entries' => [TournamentPayload::entry(['name' => '大專男單', 'tags' => []])],
        'lock_version' => $tournament->lock_version,
    ]))->assertSessionHasNoErrors();

    expect($tournament->entries()->sole()->tags()->count())->toBe(0);

    $this->actingAs($user)->get(route('tournaments.create'))
        ->assertInertia(fn ($page) => $page->where('tagLibrary', ['社會']));
});

test('a collaborator adds tags to the owner\'s library', function () {
    $owner = User::factory()->create();
    $helper = User::factory()->create();
    $tournament = Tournament::factory()->for($owner)->create();
    $tournament->collaborators()->attach($helper);

    $this->actingAs($helper)->put(route('tournaments.update', $tournament), TournamentPayload::make([
        'entries' => [['key' => 1, 'name' => '大專男團', 'team_name' => '台灣大學A', 'result' => '冠軍', 'tags' => ['學生時期']]],
        'lock_version' => $tournament->lock_version,
    ]))->assertSessionHasNoErrors();

    expect($owner->tags()->pluck('name')->all())->toBe(['學生時期'])
        ->and($helper->tags()->count())->toBe(0);
});

test('entries are validated and matches must point to an existing entry', function (array $overrides, string $errorKey) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make($overrides))
        ->assertSessionHasErrors($errorKey);
})->with([
    'tag too long' => [['entries' => [['key' => 1, 'name' => '大專男單', 'team_name' => null, 'result' => null, 'tags' => [str_repeat('標', 31)]]]], 'entries.0.tags.0'],
    'duplicate keys' => [['entries' => [
        ['key' => 1, 'name' => 'A', 'team_name' => null, 'result' => null, 'tags' => []],
        ['key' => 1, 'name' => 'B', 'team_name' => null, 'result' => null, 'tags' => []],
    ]], 'entries'],
    'unknown entry' => [['matchups' => [TournamentPayload::match(['entry_key' => 5])]], 'matchups.0.entry_key'],
]);

test('a match without an opponent name is saved as unknown and left out of frequent opponents', function () {
    $user = User::factory()->create(['username' => 'bob']);

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'is_public' => true,
        'matchups' => [
            TournamentPayload::match(['opponent_name' => '']),
            TournamentPayload::match(['opponent_name' => null, 'our_games' => 1, 'their_games' => 3, 'game_scores' => []]),
            TournamentPayload::match(['opponent_name' => '  ', 'format' => 'doubles', 'teammates' => '搭檔']),
        ],
    ]))->assertSessionHasNoErrors();

    expect(Matchup::pluck('opponent_name')->all())->toBe(['姓名不詳', '姓名不詳', '姓名不詳']);

    $this->get('/@bob')->assertInertia(fn ($page) => $page
        ->where('stats.singles.matches', 2)
        ->where('frequentOpponents', [])
        ->etc());
});

test('details nobody remembers are filled with placeholders instead of being rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'entries' => [['key' => 1, 'name' => '', 'team_name' => '不悅的黃悅', 'result' => null, 'tags' => []]],
        'matchups' => [
            TournamentPayload::match(['entry_key' => 1, 'our_games' => null, 'their_games' => null, 'won' => null, 'game_scores' => []]),
            TournamentPayload::match(['entry_key' => 1, 'format' => 'doubles', 'teammates' => null]),
        ],
        'team_ties' => [[
            'entry_key' => 1, 'opponent_team' => '', 'stage' => null, 'points_manual' => false,
            'our_points' => null, 'their_points' => null, 'notes' => null,
            'rubbers' => [TournamentPayload::rubber(1)],
        ]],
    ]))->assertSessionHasNoErrors();

    $tournament = Tournament::sole();

    expect($tournament->entries()->sole()->name)->toBe('項目不詳')
        ->and(TeamTie::sole()->opponent_team)->toBe('隊名不詳')
        ->and(Matchup::whereNull('team_tie_id')->orderBy('sort_order')->pluck('won')->all())->toBe([null, true]);
});

test('a tournament without any entry gets an unknown entry that holds every match', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'entries' => [],
        'matchups' => [TournamentPayload::match(['entry_key' => 5])],
    ]))->assertSessionHasNoErrors();

    $entry = Tournament::sole()->entries()->sole();

    expect($entry->name)->toBe('項目不詳')
        ->and(Matchup::sole()->tournament_entry_id)->toBe($entry->id);
});
