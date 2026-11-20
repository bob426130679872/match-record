<?php

namespace App\Http\Controllers;

use App\Enums\MatchFormat;
use App\Enums\PlayStyle;
use App\Enums\TournamentCategory;
use App\Http\Resources\MatchupResource;
use App\Http\Resources\TournamentResource;
use App\Models\Matchup;
use App\Models\Tournament;
use App\Models\User;
use App\Queries\PlayerStats;
use App\Queries\StatsFilter;
use App\Queries\TagMatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * 選手公開戰績主頁 /@username：生涯數據、賽事時間軸、篩選、交手紀錄。
 */
class PlayerController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        $filters = [
            'year' => $request->integer('year') ?: null,
            'category' => TournamentCategory::tryFrom($request->string('category')->toString())?->value,
            'q' => $request->string('q')->trim()->limit(50, '')->toString() ?: null,
            'opponent' => $request->string('opponent')->trim()->limit(100, '')->toString() ?: null,
            'tags' => TagMatch::fromInput($request->input('tags')),
        ];

        $tournaments = PlayerStats::withRecord($user->tournaments()->public()->getQuery())
            ->with(['coverPhoto', 'entries.tags'])
            ->when($filters['year'], fn (Builder $q, int $year) => $q->whereYear('starts_on', $year))
            ->when($filters['category'], fn (Builder $q, string $category) => $q->where('category', $category))
            ->when($filters['q'], fn (Builder $q, string $keyword) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', '%'.$this->escapeLike($keyword).'%')
                ->orWhereHas('allMatchups', fn (Builder $q) => $q->where('opponent_name', 'like', '%'.$this->escapeLike($keyword).'%'))
                ->orWhereHas('teamTies', fn (Builder $q) => $q->where('opponent_team', 'like', '%'.$this->escapeLike($keyword).'%'))))
            ->when($filters['tags'], fn (Builder $q, array $tags) => $q->whereIn('tournaments.id', TagMatch::tournamentIds($user->id, $tags)))
            ->when($filters['opponent'], fn (Builder $q, string $opponent) => $q->whereHas(
                'allMatchups',
                fn (Builder $q) => $q->where('opponent_name', $opponent)->where('involves_owner', true),
            ))
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('public/Player', [
            'player' => [
                'username' => $user->username,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'bio' => $user->bio,
                'blade' => $user->blade,
                'forehand_rubber' => $user->forehand_rubber,
                'backhand_rubber' => $user->backhand_rubber,
            ],
            'stats' => PlayerStats::career($user, $statsFilter = StatsFilter::fromRequest($request)),
            'statsFilter' => $statsFilter->toArray(),
            'statsOptions' => fn () => [
                'play_styles' => PlayStyle::options(),
                'stages' => PlayerStats::stages($user),
                'tags' => PlayerStats::publicTags($user),
            ],
            'frequentOpponents' => PlayerStats::frequentOpponents($user),
            'tournaments' => [
                'data' => TournamentResource::collection($tournaments->getCollection())->resolve($request),
                'current_page' => $tournaments->currentPage(),
                'last_page' => $tournaments->lastPage(),
                'prev_page_url' => $tournaments->previousPageUrl(),
                'next_page_url' => $tournaments->nextPageUrl(),
                'total' => $tournaments->total(),
            ],
            'headToHead' => $filters['opponent'] ? $this->headToHead($request, $user, $filters['opponent']) : null,
            'years' => $this->years($user),
            'categories' => TournamentCategory::options(),
            'filters' => $filters,
            'isOwner' => $request->user()?->id === $user->id,
        ]);
    }

    /**
     * 與某位對手的單打交手：總戰績與每一場。
     *
     * @return array{opponent: string, wins: int, losses: int, matches: array<int, array<string, mixed>>}
     */
    private function headToHead(Request $request, User $user, string $opponent): array
    {
        $matches = Matchup::query()
            ->where('opponent_name', $opponent)
            ->where('involves_owner', true)
            ->where('format', MatchFormat::Singles)
            ->whereNotNull('won')
            ->whereHas('tournament', fn (Builder $q) => $q->where('user_id', $user->id)->where('is_public', true))
            ->with(['tournament', 'teamTie'])
            ->get()
            ->sortByDesc(fn (Matchup $m) => $m->tournament->starts_on->toDateString().'-'.$m->tournament_id)
            ->values();

        $wins = $matches->filter(fn (Matchup $m) => $m->won === true)->count();

        return [
            'opponent' => $opponent,
            'wins' => $wins,
            'losses' => $matches->count() - $wins,
            'matches' => $matches->map(fn (Matchup $m) => [
                ...(new MatchupResource($m))->resolve($request),
                'tournament' => [
                    'id' => $m->tournament->id,
                    'title' => $m->tournament->title,
                    'starts_on' => $m->tournament->starts_on->toDateString(),
                ],
                'opponent_team' => $m->teamTie?->opponent_team,
            ])->all(),
        ];
    }

    /**
     * 有公開賽事的年份，給篩選器用。
     *
     * @return array<int, int>
     */
    private function years(User $user): array
    {
        return Tournament::query()
            ->where('user_id', $user->id)
            ->where('is_public', true)
            ->select(DB::raw('distinct year(starts_on) as year'))
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($year) => (int) $year)
            ->all();
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
