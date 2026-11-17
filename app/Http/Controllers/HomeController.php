<?php

namespace App\Http\Controllers;

use App\Http\Resources\TournamentResource;
use App\Models\Tournament;
use App\Queries\PlayerStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $latest = PlayerStats::withRecord(Tournament::query()->public())
            ->with(['user', 'coverPhoto'])
            ->latest()
            ->limit(9)
            ->get();

        return Inertia::render('public/Home', [
            'latestTournaments' => TournamentResource::collection($latest)->resolve($request),
        ]);
    }
}
