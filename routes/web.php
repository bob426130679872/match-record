<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\TournamentCollaboratorController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\TournamentDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// 公開戰績頁：/@username 與單一賽事詳情
Route::get('@{user:username}', [PlayerController::class, 'show'])->name('players.show');
Route::get('@{user:username}/tournaments/{tournament}', [TournamentController::class, 'show'])
    ->scopeBindings()
    ->name('tournaments.show');

// 訪客也能下載公開賽事中設為公開的文件，權限在 controller 裡檢查
Route::get('documents/{document}/download', [TournamentDocumentController::class, 'download'])
    ->middleware('throttle:120,1')
    ->name('documents.download');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('tournaments', TournamentController::class)->except(['index', 'show']);

    Route::post('tournaments/{tournament}/collaborators', [TournamentCollaboratorController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('tournaments.collaborators.store');
    Route::delete('tournaments/{tournament}/collaborators/{user:username}', [TournamentCollaboratorController::class, 'destroy'])
        ->withoutScopedBindings()
        ->name('tournaments.collaborators.destroy');

    Route::post('tournaments/{tournament}/photos', [PhotoController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('photos.store');
    Route::patch('tournaments/{tournament}/photos/order', [PhotoController::class, 'reorder'])->name('photos.reorder');
    Route::patch('photos/{photo}', [PhotoController::class, 'update'])->name('photos.update');
    Route::delete('photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');

    Route::post('tournaments/{tournament}/documents', [TournamentDocumentController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('documents.store');
    Route::patch('documents/{document}', [TournamentDocumentController::class, 'update'])->name('documents.update');
    Route::delete('documents/{document}', [TournamentDocumentController::class, 'destroy'])->name('documents.destroy');
});

require __DIR__.'/settings.php';
