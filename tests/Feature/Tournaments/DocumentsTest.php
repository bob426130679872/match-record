<?php

use App\Models\Tournament;
use App\Models\TournamentDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(TournamentDocument::DISK);
});

function uploadDocument(User $user, Tournament $tournament, ?UploadedFile $file = null)
{
    return test()->actingAs($user)->post(route('documents.store', $tournament), [
        'document' => $file ?? UploadedFile::fake()->create('秩序冊.pdf', 200, 'application/pdf'),
    ]);
}

test('the owner can upload a document, which starts private', function () {
    $tournament = Tournament::factory()->create();

    uploadDocument($tournament->user, $tournament)->assertSessionHasNoErrors();

    $document = TournamentDocument::sole();
    expect($document->name)->toBe('秩序冊.pdf')
        ->and($document->is_public)->toBeFalse()
        ->and($document->uploaded_by)->toBe($tournament->user_id)
        ->and($document->path)->toStartWith("documents/tournaments/{$tournament->id}/");
    Storage::disk(TournamentDocument::DISK)->assertExists($document->path);
});

test('collaborators can upload but strangers cannot', function () {
    $tournament = Tournament::factory()->create();
    $collaborator = User::factory()->create();
    $tournament->collaborators()->attach($collaborator);

    uploadDocument($collaborator, $tournament)->assertSessionHasNoErrors();
    uploadDocument(User::factory()->create(), $tournament)->assertForbidden();

    expect(TournamentDocument::count())->toBe(1);
});

test('unsupported file types are rejected', function () {
    $tournament = Tournament::factory()->create();

    uploadDocument($tournament->user, $tournament, UploadedFile::fake()->create('evil.html', 1, 'text/html'))
        ->assertSessionHasErrors('document');
    uploadDocument($tournament->user, $tournament, UploadedFile::fake()->create('script.php', 1))
        ->assertSessionHasErrors('document');

    expect(TournamentDocument::count())->toBe(0);
});

test('download access follows document and tournament visibility', function () {
    $tournament = Tournament::factory()->create(['is_public' => true]);
    uploadDocument($tournament->user, $tournament);
    $document = TournamentDocument::sole();
    $url = route('documents.download', $document);
    auth()->logout();

    // 不公開：只有編輯者能下載
    $this->get($url)->assertNotFound();
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->actingAs($tournament->user)->get($url)
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Disposition', "attachment; filename=document-{$document->id}.pdf; filename*=utf-8''".rawurlencode('秩序冊.pdf'));

    // 公開文件在公開賽事裡誰都能下載
    $document->update(['is_public' => true]);
    auth()->logout();
    $this->get($url)->assertOk();

    // 賽事改成私人後，公開的文件也看不到
    $tournament->update(['is_public' => false]);
    $this->get($url)->assertNotFound();
});

test('the public page lists only public documents to visitors but all to editors', function () {
    $tournament = Tournament::factory()->create(['is_public' => true]);
    $tournament->documents()->createMany([
        ['name' => '公開.pdf', 'path' => 'a', 'mime_type' => 'application/pdf', 'size' => 1, 'is_public' => true],
        ['name' => '私人.pdf', 'path' => 'b', 'mime_type' => 'application/pdf', 'size' => 1, 'is_public' => false],
    ]);
    $url = route('tournaments.show', ['user' => $tournament->user->username, 'tournament' => $tournament]);

    $this->get($url)->assertInertia(fn ($page) => $page
        ->has('tournament.documents', 1)
        ->where('tournament.documents.0.name', '公開.pdf'));

    $this->actingAs($tournament->user)->get($url)
        ->assertInertia(fn ($page) => $page->has('tournament.documents', 2));
});

test('documents can be renamed, published and deleted, and leave no files behind', function () {
    $tournament = Tournament::factory()->create();
    uploadDocument($tournament->user, $tournament);
    $document = TournamentDocument::sole();

    $this->actingAs($tournament->user)
        ->patch(route('documents.update', $document), ['name' => '2026 秩序冊', 'is_public' => true])
        ->assertSessionHasNoErrors();

    $document->refresh();
    expect($document->name)->toBe('2026 秩序冊.pdf')
        ->and($document->is_public)->toBeTrue();

    $this->actingAs(User::factory()->create())
        ->delete(route('documents.destroy', $document))
        ->assertForbidden();

    $this->actingAs($tournament->user)->delete(route('documents.destroy', $document));

    expect(TournamentDocument::count())->toBe(0);
    Storage::disk(TournamentDocument::DISK)->assertMissing($document->path);
});

test('deleting a tournament removes its document files', function () {
    $tournament = Tournament::factory()->create();
    uploadDocument($tournament->user, $tournament);
    $path = TournamentDocument::sole()->path;

    $this->actingAs($tournament->user)->delete(route('tournaments.destroy', $tournament));

    Storage::disk(TournamentDocument::DISK)->assertMissing($path);
});
