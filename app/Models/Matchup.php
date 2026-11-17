<?php

namespace App\Models;

use App\Enums\MatchFormat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 一場對戰：個人賽的一場，或團體賽的一點（team_tie_id 有值）。
 * 勝敗不存欄位，由局數判斷（大比分不允許平手）。
 *
 * @property int $id
 * @property int $tournament_id
 * @property int|null $team_tie_id
 * @property int|null $rubber_no
 * @property MatchFormat $format
 * @property string|null $stage
 * @property bool $involves_owner
 * @property string|null $teammates
 * @property string $opponent_name
 * @property list<string>|null $play_styles
 * @property int $our_games
 * @property int $their_games
 * @property list<array{0: int, 1: int}>|null $game_scores
 * @property string|null $notes
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'team_tie_id', 'rubber_no', 'format', 'stage', 'involves_owner', 'teammates', 'opponent_name',
    'play_styles', 'our_games', 'their_games', 'game_scores', 'notes', 'sort_order',
])]
class Matchup extends Model
{
    protected function casts(): array
    {
        return [
            'format' => MatchFormat::class,
            'involves_owner' => 'boolean',
            'play_styles' => 'array',
            'game_scores' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Tournament, $this>
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /**
     * @return BelongsTo<TeamTie, $this>
     */
    public function teamTie(): BelongsTo
    {
        return $this->belongsTo(TeamTie::class);
    }

    public function won(): bool
    {
        return $this->our_games > $this->their_games;
    }
}
