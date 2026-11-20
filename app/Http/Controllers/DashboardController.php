<?php

namespace App\Http\Controllers;

use App\Http\Resources\TournamentResource;
use App\Models\User;
use App\Queries\PlayerStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * 個人管理後台：所有賽事（含私人）、別人開給我共同編輯的賽事與快速新增。
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $tournaments = PlayerStats::withRecord($user->tournaments()->getQuery())
            ->with(['coverPhoto', 'entries.tags'])
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        // 別人開給我共同編輯的賽事（不算進我的戰績）
        $shared = $user->collaboratingTournaments()
            ->with(['coverPhoto', 'user', 'entries.tags'])
            ->orderByDesc('starts_on')
            ->orderByDesc('tournaments.id')
            ->get();

        return Inertia::render('Dashboard', [
            'tournaments' => TournamentResource::collection($tournaments)->resolve($request),
            'sharedTournaments' => TournamentResource::collection($shared)->resolve($request),
            'stats' => PlayerStats::career($user),
        ]);
    }
}
