<?php

namespace App\Http\Controllers;

use App\Actions\Tournaments\SaveTournament;
use App\Enums\MatchFormat;
use App\Enums\PlayStyle;
use App\Enums\TournamentCategory;
use App\Http\Requests\TournamentRequest;
use App\Http\Resources\TournamentResource;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TournamentController extends Controller
{
    /**
     * 公開的單一賽事詳情頁：/@username/tournaments/{id}。
     * 私人賽事對其他人回 404，不透露賽事存在。
     */
    public function show(Request $request, User $user, Tournament $tournament): Response
    {
        abort_unless(Gate::allows('view', $tournament), 404);

        $this->loadDetail($tournament);

        return Inertia::render('public/Tournament', [
            'player' => $this->playerPayload($user),
            'tournament' => (new TournamentResource($tournament))->detailed()->resolve($request),
            'canEdit' => $request->user()?->can('update', $tournament) ?? false,
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('tournaments/Create', $this->formOptions($user));
    }

    public function store(TournamentRequest $request, SaveTournament $save): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $tournament = $save->handle($user, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => '賽事已建立，可以接著上傳相簿。']);

        return to_route('tournaments.edit', $tournament);
    }

    public function edit(Request $request, Tournament $tournament): Response
    {
        Gate::authorize('update', $tournament);

        $this->loadDetail($tournament);

        $tournament->load(['user', 'collaborators']);

        return Inertia::render('tournaments/Edit', [
            // 共編者編輯時，標籤記在賽事擁有者的標籤庫
            ...$this->formOptions($tournament->user),
            'tournament' => (new TournamentResource($tournament))->detailed()->resolve($request),
            'owner' => $this->playerPayload($tournament->user),
            'collaborators' => $tournament->collaborators->map(fn (User $user) => $this->playerPayload($user))->all(),
            'canDelete' => $request->user()?->can('delete', $tournament) ?? false,
        ]);
    }

    public function update(TournamentRequest $request, Tournament $tournament, SaveTournament $save): RedirectResponse
    {
        Gate::authorize('update', $tournament);

        // 共編者存檔也不會改變擁有者，所以傳建立者進去
        $save->handle($tournament->user, $request->validated(), $tournament);

        Inertia::flash('toast', ['type' => 'success', 'message' => '賽事已儲存。']);

        return to_route('tournaments.edit', $tournament);
    }

    public function destroy(Tournament $tournament): RedirectResponse
    {
        Gate::authorize('delete', $tournament);

        $tournament->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => '賽事已刪除。']);

        return to_route('dashboard');
    }

    private function loadDetail(Tournament $tournament): void
    {
        $tournament->load(['matchups', 'teamTies.rubbers', 'entries.tags', 'photos', 'coverPhoto', 'documents']);
    }

    /**
     * @return array{username: string, name: string, avatar: string|null}
     */
    private function playerPayload(User $user): array
    {
        return ['username' => $user->username, 'name' => $user->name, 'avatar' => $user->avatar];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $owner): array
    {
        return [
            'tagLibrary' => array_values($owner->tags()->pluck('name')->all()),
            'categories' => TournamentCategory::options(),
            'formats' => MatchFormat::options(),
            'playStyles' => PlayStyle::options(),
        ];
    }
}
