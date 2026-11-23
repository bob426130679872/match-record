<?php

namespace App\Http\Resources;

use App\Models\TeamTie;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TeamTie
 */
class TeamTieResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entry_id' => $this->tournament_entry_id,
            'opponent_team' => $this->opponent_team,
            'opponent_roster' => $this->opponent_roster ?? [],
            'stage' => $this->stage,
            'our_points' => $this->our_points,
            'their_points' => $this->their_points,
            'points_manual' => $this->points_manual,
            'notes' => $this->notes,
            'won' => $this->won(),
            'rubbers' => MatchupResource::collection($this->whenLoaded('rubbers'))->resolve($request),
        ];
    }
}
