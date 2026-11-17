<?php

use App\Models\Photo;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('public'));

function uploadPhoto(Tournament $tournament, ?UploadedFile $file = null)
{
    return test()->actingAs($tournament->user)->post(route('photos.store', $tournament), [
        'photo' => $file ?? UploadedFile::fake()->image('match.jpg', 3000, 2000),
    ]);
}

test('uploading a photo stores resized webp versions and sets the cover', function () {
    $tournament = Tournament::factory()->create();

    uploadPhoto($tournament)->assertSessionHasNoErrors();

    $photo = Photo::sole();
    Storage::disk('public')->assertExists([$photo->display_path, $photo->thumb_path]);

    expect($photo->width)->toBe(2048)
        ->and($photo->height)->toBe(1365)
        ->and($photo->display_path)->toStartWith("tournaments/{$tournament->id}/")
        ->and($photo->display_path)->toEndWith('.webp')
        ->and($tournament->fresh()->cover_photo_id)->toBe($photo->id);
});

test('non-image and oversized files are rejected', function (UploadedFile $file) {
    $tournament = Tournament::factory()->create();

    uploadPhoto($tournament, $file)->assertSessionHasErrors('photo');

    expect(Photo::count())->toBe(0);
})->with([
    'pdf' => fn () => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
    'too large' => fn () => UploadedFile::fake()->image('big.jpg')->size(16 * 1024),
]);

test('an unreadable image gets a friendly error instead of a crash', function () {
    $tournament = Tournament::factory()->create();
    // 副檔名與 MIME 都是 JPEG，但內容是壞的
    $file = UploadedFile::fake()->createWithContent('broken.jpg', "\xFF\xD8\xFF\xE0".str_repeat('x', 100));

    uploadPhoto($tournament, $file)->assertSessionHasErrors('photo');

    expect(Photo::count())->toBe(0);
});

test('other users cannot add, edit or delete photos', function () {
    $tournament = Tournament::factory()->create();
    uploadPhoto($tournament);
    $photo = Photo::sole();
    $other = User::factory()->create();

    $this->actingAs($other)->post(route('photos.store', $tournament), [
        'photo' => UploadedFile::fake()->image('x.jpg'),
    ])->assertForbidden();
    $this->actingAs($other)->patch(route('photos.update', $photo), ['caption' => 'hi'])->assertForbidden();
    $this->actingAs($other)->delete(route('photos.destroy', $photo))->assertForbidden();
    $this->actingAs($other)->patch(route('photos.reorder', $tournament), ['ids' => [$photo->id]])->assertForbidden();
});

test('captions, cover and order can be changed', function () {
    $tournament = Tournament::factory()->create();
    uploadPhoto($tournament);
    uploadPhoto($tournament);
    [$first, $second] = Photo::orderBy('id')->get();

    $this->actingAs($tournament->user)
        ->patch(route('photos.update', $second), ['caption' => '頒獎', 'is_cover' => true])
        ->assertSessionHasNoErrors();
    $this->actingAs($tournament->user)
        ->patch(route('photos.reorder', $tournament), ['ids' => [$second->id, $first->id]])
        ->assertSessionHasNoErrors();

    expect($second->fresh()->caption)->toBe('頒獎')
        ->and($tournament->fresh()->cover_photo_id)->toBe($second->id)
        ->and($tournament->photos()->pluck('id')->all())->toBe([$second->id, $first->id]);
});

test('photos from another tournament cannot be reordered in', function () {
    $tournament = Tournament::factory()->create();
    $otherTournament = Tournament::factory()->create();
    uploadPhoto($otherTournament);

    $this->actingAs($tournament->user)
        ->patch(route('photos.reorder', $tournament), ['ids' => [Photo::sole()->id]])
        ->assertSessionHasErrors('ids.0');
});

test('deleting the cover photo removes its files and picks the next cover', function () {
    $tournament = Tournament::factory()->create();
    uploadPhoto($tournament);
    uploadPhoto($tournament);
    [$first, $second] = Photo::orderBy('id')->get();

    $this->actingAs($tournament->user)->delete(route('photos.destroy', $first));

    Storage::disk('public')->assertMissing([$first->display_path, $first->thumb_path]);
    expect($tournament->fresh()->cover_photo_id)->toBe($second->id);
});

test('deleting a tournament or account removes its photo files', function () {
    $tournament = Tournament::factory()->create();
    uploadPhoto($tournament);
    $photo = Photo::sole();

    $tournament->user->delete();

    Storage::disk('public')->assertMissing($photo->display_path);
    expect(Tournament::count())->toBe(0);
});
