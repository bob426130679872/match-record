<?php

use App\Models\Tag;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tournaments\TournamentPayload;

uses(RefreshDatabase::class);

require_once __DIR__.'/TournamentTestHelpers.php';

/**
 * 建一場公開賽事：大專男單（贏）與社會單打（輸）各一場，項目各帶標籤。
 */
function tournamentWithTaggedEntries(User $user, string $title = '2023 交大盃'): Tournament
{
    test()->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make([
        'title' => $title,
        'entries' => [
            ['key' => 1, 'name' => '大專男單', 'team_name' => null, 'result' => '季軍', 'tags' => ['大專', '單打']],
            ['key' => 2, 'name' => '社會單打', 'team_name' => null, 'result' => null, 'tags' => ['社會', '單打']],
        ],
        'matchups' => [
            TournamentPayload::match(['entry_key' => 1, 'opponent_name' => '林均豪', 'our_games' => 3, 'their_games' => 1]),
            TournamentPayload::match(['entry_key' => 2, 'opponent_name' => '黃培祐', 'our_games' => 1, 'their_games' => 3, 'game_scores' => []]),
        ],
    ]))->assertSessionHasNoErrors();

    return Tournament::query()->where('title', $title)->sole();
}

test('the win rate can be filtered by tags, requiring every selected tag', function () {
    $user = User::factory()->create();
    tournamentWithTaggedEntries($user);

    $singles = fn (array $tags) => test()->get(route('players.show', [$user->username, 'stats' => ['tags' => $tags]]))
        ->assertOk()
        ->viewData('page')['props']['stats']['singles'];

    expect($singles([]))->toMatchArray(['wins' => 1, 'losses' => 1])
        ->and($singles(['單打']))->toMatchArray(['wins' => 1, 'losses' => 1])
        ->and($singles(['大專']))->toMatchArray(['wins' => 1, 'losses' => 0])
        ->and($singles(['社會', '單打']))->toMatchArray(['wins' => 0, 'losses' => 1])
        ->and($singles(['社會', '大專']))->toMatchArray(['wins' => 0, 'losses' => 0]);
});

test('the tournament list on the player page can be filtered by tags', function () {
    $user = User::factory()->create();
    tournamentWithTaggedEntries($user, '有標籤');
    test()->actingAs($user)->post(route('tournaments.store'), TournamentPayload::make(['title' => '沒標籤']));

    $this->get(route('players.show', [$user->username, 'tags' => ['社會']]))
        ->assertInertia(fn ($page) => $page
            ->where('tournaments.total', 1)
            ->where('tournaments.data.0.title', '有標籤')
            ->where('filters.tags', ['社會'])
            ->where('statsOptions.tags', ['單打', '大專', '社會']));
});

test('tags on private tournaments are not offered on the public page', function () {
    $user = User::factory()->create();
    tournamentWithTaggedEntries($user)->update(['is_public' => false]);

    $this->get(route('players.show', $user->username))
        ->assertInertia(fn ($page) => $page->where('statsOptions.tags', []));
});

test('the tag library lists tags with how often they are used', function () {
    $user = User::factory()->create();
    tournamentWithTaggedEntries($user);

    $this->actingAs($user)->get(route('tags.edit'))
        ->assertInertia(fn ($page) => $page
            ->component('settings/Tags')
            ->where('tags.0.name', '單打')
            ->where('tags.0.entries_count', 2)
            ->where('tags.1.name', '大專')
            ->where('tags.1.entries_count', 1));
});

test('renaming a tag renames it everywhere, and renaming to an existing tag merges them', function () {
    $user = User::factory()->create();
    tournamentWithTaggedEntries($user);
    $college = $user->tags()->where('name', '大專')->sole();
    $singles = $user->tags()->where('name', '單打')->sole();

    $this->actingAs($user)->patch(route('tags.update', $college), ['name' => ' 學生時期 '])->assertSessionHasNoErrors();
    expect($college->fresh()->name)->toBe('學生時期');

    // 社會 併入 單打：社會單打項目原本就有單打，不會重複
    $social = $user->tags()->where('name', '社會')->sole();
    $this->actingAs($user)->patch(route('tags.update', $social), ['name' => '單打'])->assertSessionHasNoErrors();

    expect(Tag::find($social->id))->toBeNull()
        ->and($user->tags()->pluck('name')->all())->toBe(['單打', '學生時期'])
        ->and($singles->entries()->count())->toBe(2);
});

test('deleting a tag removes it from entries but keeps the entries', function () {
    $user = User::factory()->create();
    $tournament = tournamentWithTaggedEntries($user);
    $singles = $user->tags()->where('name', '單打')->sole();

    $this->actingAs($user)->delete(route('tags.destroy', $singles))->assertRedirect();

    expect(Tag::find($singles->id))->toBeNull()
        ->and($tournament->entries()->count())->toBe(2)
        ->and($tournament->entries()->first()->tags()->pluck('name')->all())->toBe(['大專']);
});

test('other users cannot rename or delete someone else\'s tags', function () {
    $owner = User::factory()->create();
    tournamentWithTaggedEntries($owner);
    $tag = $owner->tags()->first();
    $other = User::factory()->create();

    $this->actingAs($other)->patch(route('tags.update', $tag), ['name' => '亂改'])->assertNotFound();
    $this->actingAs($other)->delete(route('tags.destroy', $tag))->assertNotFound();

    expect($tag->fresh())->not->toBeNull();
});

test('a tag name is required and limited to 30 characters', function () {
    $user = User::factory()->create();
    tournamentWithTaggedEntries($user);
    $tag = $user->tags()->first();

    $this->actingAs($user)->patch(route('tags.update', $tag), ['name' => ''])->assertSessionHasErrors('name');
    $this->actingAs($user)->patch(route('tags.update', $tag), ['name' => str_repeat('標', 31)])->assertSessionHasErrors('name');
});
