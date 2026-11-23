<?php

use App\Models\Matchup;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tournaments\TournamentPayload;

uses(RefreshDatabase::class);

require_once __DIR__.'/TournamentTestHelpers.php';

function writeImportFile(array $items): string
{
    $path = tempnam(sys_get_temp_dir(), 'import').'.json';
    file_put_contents($path, json_encode($items));

    return $path;
}

test('tournaments are imported through the same validation and skipped when already present', function () {
    $user = User::factory()->create(['username' => 'bob']);
    $path = writeImportFile([
        TournamentPayload::make([
            'title' => '2020 成大盃',
            'matchups' => [TournamentPayload::match(['our_games' => null, 'their_games' => null, 'won' => true, 'game_scores' => []])],
            'photos' => [],
        ]),
    ]);

    $this->artisan('tournaments:import', ['file' => $path, '--user' => 'bob'])->assertSuccessful();
    $this->artisan('tournaments:import', ['file' => $path, '--user' => 'bob'])
        ->expectsOutputToContain('跳過 1 場')
        ->assertSuccessful();

    expect(Tournament::sole()->user_id)->toBe($user->id)
        ->and(Matchup::sole()->won)->toBeTrue();
});

test('invalid tournaments are reported and nothing is written for them', function () {
    User::factory()->create(['username' => 'bob']);
    $path = writeImportFile([
        TournamentPayload::make(['matchups' => [TournamentPayload::match(['our_games' => 5, 'their_games' => 0, 'game_scores' => []])]]),
    ]);

    $this->artisan('tournaments:import', ['file' => $path, '--user' => 'bob'])
        ->expectsOutputToContain('matchups.0.our_games')
        ->assertFailed();

    expect(Tournament::count())->toBe(0);
});

test('a dry run writes nothing', function () {
    User::factory()->create(['username' => 'bob']);
    $path = writeImportFile([TournamentPayload::make()]);

    $this->artisan('tournaments:import', ['file' => $path, '--user' => 'bob', '--dry-run' => true])->assertSuccessful();

    expect(Tournament::count())->toBe(0);
});
