<?php

namespace App\Http\Resources;

use App\Models\Matchup;
use App\Support\OpponentStyle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Matchup
 */
class MatchupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rubber_no' => $this->rubber_no,
            'entry_id' => $this->tournament_entry_id,
            'format' => $this->format->value,
            'format_label' => $this->format->label(),
            'stage' => $this->stage,
            'involves_owner' => $this->involves_owner,
            'teammates' => $this->teammates,
            'opponent_name' => $this->opponent_name,
            'opponent_hand' => $this->opponent_hand,
            'opponent_grip' => $this->opponent_grip,
            'opponent_forehand' => $this->opponent_forehand,
            'opponent_backhand' => $this->opponent_backhand,
            'play_style_labels' => OpponentStyle::labels($this->opponent_hand, $this->opponent_grip, $this->opponent_forehand, $this->opponent_backhand),
            'second_opponent_hand' => $this->second_opponent_hand,
            'second_opponent_grip' => $this->second_opponent_grip,
            'second_opponent_forehand' => $this->second_opponent_forehand,
            'second_opponent_backhand' => $this->second_opponent_backhand,
            'second_play_style_labels' => OpponentStyle::labels($this->second_opponent_hand, $this->second_opponent_grip, $this->second_opponent_forehand, $this->second_opponent_backhand),
            'our_games' => $this->our_games,
            'their_games' => $this->their_games,
            'game_scores' => $this->game_scores ?? [],
            'notes' => $this->notes,
            'won' => $this->won,
        ];
    }
}
