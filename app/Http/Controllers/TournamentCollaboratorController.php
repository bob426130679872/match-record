<?php

namespace App\Http\Controllers;

use App\Models\Tournament;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * 共同編輯者：輸入對方的帳號代稱就直接加入，建立者與共編者都可以新增或移除。
 */
class TournamentCollaboratorController extends Controller
{
    public const int MAX_COLLABORATORS = 10;

    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        Gate::authorize('update', $tournament);

        $validated = $request->validate(
            ['username' => ['required', 'string', 'max:31']],
            [],
            ['username' => '帳號代稱'],
        );

        $username = strtolower(ltrim(trim($validated['username']), '@'));
        $user = User::query()->where('username', $username)->first();

        $error = match (true) {
            $user === null => "找不到 @{$username} 這個帳號。",
            $user->id === $tournament->user_id => '建立者本來就能編輯這場賽事。',
            $tournament->collaborators()->whereKey($user->id)->exists() => "@{$username} 已經是共同編輯者了。",
            $tournament->collaborators()->count() >= self::MAX_COLLABORATORS => '一場賽事最多 '.self::MAX_COLLABORATORS.' 位共同編輯者。',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['username' => $error]);
        }

        $tournament->collaborators()->attach($user, ['added_by' => $request->user()?->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "已讓 {$user->name}（@{$user->username}）一起編輯。"]);

        return back();
    }

    public function destroy(Request $request, Tournament $tournament, User $user): RedirectResponse
    {
        Gate::authorize('update', $tournament);

        $tournament->collaborators()->detach($user);

        // 自己退出共編：已經沒有權限留在編輯頁
        if ($request->user()?->id === $user->id) {
            Inertia::flash('toast', ['type' => 'success', 'message' => '你已退出這場賽事的共同編輯。']);

            return to_route('dashboard');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "已移除 {$user->name} 的編輯權限。"]);

        return back();
    }
}
