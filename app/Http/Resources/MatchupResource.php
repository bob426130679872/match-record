<?php

namespace App\Http\Resources;

use App\Enums\PlayStyle;
use App\Models\Matchup;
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
            'play_styles' => $this->play_styles ?? [],
            'play_style_labels' => array_map(
                fn (string $style) => PlayStyle::tryFrom($style)?->label() ?? $style,
                $this->play_styles ?? [],
            ),
            'our_games' => $this->our_games,
            'their_games' => $this->their_games,
            'game_scores' => $this->game_scores ?? [],
            'notes' => $this->notes,
            'won' => $this->won,
        ];
    }
}
