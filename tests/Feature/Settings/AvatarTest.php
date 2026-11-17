<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a user can upload and remove an avatar', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('avatar.store'), ['avatar' => UploadedFile::fake()->image('me.png', 800, 600)])
        ->assertSessionHasNoErrors();

    $path = $user->fresh()->avatar_path;
    Storage::disk('public')->assertExists($path);
    expect($user->fresh()->avatar)->toEndWith('.webp');

    $this->actingAs($user)->delete(route('avatar.destroy'));

    Storage::disk('public')->assertMissing($path);
    expect($user->fresh()->avatar_path)->toBeNull();
});

test('profile settings save the bio and equipment', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'username' => 'NewName',
            'name' => $user->name,
            'email' => $user->email,
            'bio' => '右手橫拍',
            'blade' => 'Viscaria',
            'forehand_rubber' => 'Dignics 09C',
            'backhand_rubber' => 'Tenergy 05',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh())
        ->username->toBe('newname')
        ->bio->toBe('右手橫拍')
        ->blade->toBe('Viscaria');
});

test('username must be unique', function () {
    User::factory()->create(['username' => 'taken']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['username' => 'TAKEN', 'name' => 'x', 'email' => $user->email])
        ->assertSessionHasErrors('username');
});
