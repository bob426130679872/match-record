<?php

use App\Actions\Tournaments\SaveTournament;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tournaments\TournamentPayload;

uses(RefreshDatabase::class);

require_once __DIR__.'/TournamentTestHelpers.php';

/**
 * @return array{0: User, 1: Tournament}
 */
function ownedTournament(array $overrides = []): array
{
    $owner = User::factory()->create(['username' => 'owner', 'name' => '建立者']);
    $tournament = app(SaveTournament::class)->handle($owner, TournamentPayload::make($overrides));

    return [$owner, $tournament];
}

test('the owner can add a collaborator by username', function () {
    [$owner, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);

    $this->actingAs($owner)
        ->post(route('tournaments.collaborators.store', $tournament), ['username' => ' @Friend '])
        ->assertSessionHasNoErrors();

    expect($tournament->collaborators()->pluck('users.id')->all())->toBe([$friend->id])
        ->and($tournament->collaborators()->first()->pivot->added_by)->toBe($owner->id);
});

test('adding a collaborator reports helpful errors', function (string $username, string $message) {
    [$owner, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    $this->actingAs($owner)
        ->post(route('tournaments.collaborators.store', $tournament), ['username' => $username])
        ->assertSessionHasErrors(['username' => $message]);
})->with([
    'unknown user' => ['nobody', '找不到 @nobody 這個帳號。'],
    'the owner' => ['owner', '建立者本來就能編輯這場賽事。'],
    'already added' => ['friend', '@friend 已經是共同編輯者了。'],
]);

test('a collaborator can edit everything but ownership stays with the owner', function () {
    [$owner, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    $this->actingAs($friend)->get(route('tournaments.edit', $tournament))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('owner.username', 'owner')
            ->where('collaborators.0.username', 'friend')
            ->where('canDelete', false));

    $this->actingAs($friend)
        ->put(route('tournaments.update', $tournament), TournamentPayload::make([
            'title' => '改過的名稱',
            'is_public' => false,
            'lock_version' => 0,
        ]))
        ->assertSessionHasNoErrors();

    $tournament->refresh();
    expect($tournament->title)->toBe('改過的名稱')
        ->and($tournament->is_public)->toBeFalse()
        ->and($tournament->user_id)->toBe($owner->id)
        ->and($tournament->lock_version)->toBe(1);

    // 共編者也能再邀請別人
    User::factory()->create(['username' => 'third']);
    $this->actingAs($friend)
        ->post(route('tournaments.collaborators.store', $tournament), ['username' => 'third'])
        ->assertSessionHasNoErrors();
    expect($tournament->collaborators()->count())->toBe(2);
});

test('only the owner can delete the tournament', function () {
    [$owner, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    $this->actingAs($friend)->delete(route('tournaments.destroy', $tournament))->assertForbidden();
    $this->actingAs($owner)->get(route('tournaments.edit', $tournament))
        ->assertInertia(fn ($page) => $page->where('canDelete', true));
});

test('a collaborator can leave and loses access', function () {
    [, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    $this->actingAs($friend)
        ->delete(route('tournaments.collaborators.destroy', [$tournament, 'friend']))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($friend)->get(route('tournaments.edit', $tournament))->assertForbidden();
});

test('the owner can remove a collaborator', function () {
    [$owner, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    $this->actingAs($owner)
        ->from(route('tournaments.edit', $tournament))
        ->delete(route('tournaments.collaborators.destroy', [$tournament, 'friend']))
        ->assertRedirect(route('tournaments.edit', $tournament));

    expect($tournament->collaborators()->count())->toBe(0);
});

test('strangers cannot edit or manage collaborators', function () {
    [, $tournament] = ownedTournament();
    $stranger = User::factory()->create(['username' => 'stranger']);

    $this->actingAs($stranger)->get(route('tournaments.edit', $tournament))->assertForbidden();
    $this->actingAs($stranger)
        ->post(route('tournaments.collaborators.store', $tournament), ['username' => 'stranger'])
        ->assertForbidden();
});

test('collaborators can see a private tournament and find it on their dashboard', function () {
    [, $tournament] = ownedTournament(['is_public' => false]);
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    $this->get(route('tournaments.show', ['user' => 'owner', 'tournament' => $tournament]))->assertNotFound();
    $this->actingAs($friend)
        ->get(route('tournaments.show', ['user' => 'owner', 'tournament' => $tournament]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('canEdit', true));

    $this->actingAs($friend)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('tournaments', 0)
            ->has('sharedTournaments', 1)
            ->where('sharedTournaments.0.user.username', 'owner')
            // 共編的賽事不算進共編者的戰績
            ->where('stats.singles.matches', 0));
});

test('a stale edit is rejected instead of overwriting someone else', function () {
    [$owner, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    // 兩人都在版本 0 打開編輯頁；共編者先存
    $this->actingAs($friend)
        ->put(route('tournaments.update', $tournament), TournamentPayload::make(['title' => '共編者的版本', 'lock_version' => 0]))
        ->assertSessionHasNoErrors();

    // 建立者拿舊版本存檔：擋下，不覆蓋
    $this->actingAs($owner)
        ->put(route('tournaments.update', $tournament), TournamentPayload::make(['title' => '建立者的舊版本', 'lock_version' => 0]))
        ->assertSessionHasErrors('lock_version');

    expect($tournament->refresh()->title)->toBe('共編者的版本')
        ->and($tournament->lock_version)->toBe(1);

    // 重新整理後拿到新版本就能存
    $this->actingAs($owner)->get(route('tournaments.edit', $tournament))
        ->assertInertia(fn ($page) => $page->where('tournament.lock_version', 1));
    $this->actingAs($owner)
        ->put(route('tournaments.update', $tournament), TournamentPayload::make(['title' => '建立者的新版本', 'lock_version' => 1]))
        ->assertSessionHasNoErrors();

    expect($tournament->refresh()->title)->toBe('建立者的新版本');
});

test('deleting a collaborator account removes the collaboration', function () {
    [, $tournament] = ownedTournament();
    $friend = User::factory()->create(['username' => 'friend']);
    $tournament->collaborators()->attach($friend);

    $friend->delete();

    expect($tournament->collaborators()->count())->toBe(0)
        ->and(Tournament::query()->whereKey($tournament->id)->exists())->toBeTrue();
});
