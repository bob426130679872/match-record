<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 團體對決：一場隊伍對隊伍的比賽，底下有多個點（rubbers）。
 *
 * @property int $id
 * @property int $tournament_id
 * @property int|null $tournament_entry_id 所屬參賽項目
 * @property string $opponent_team
 * @property list<string>|null $opponent_roster 對手名單
 * @property string|null $stage
 * @property int $our_points
 * @property int $their_points
 * @property bool $points_manual
 * @property string|null $notes
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['tournament_entry_id', 'opponent_team', 'opponent_roster', 'stage', 'our_points', 'their_points', 'points_manual', 'notes', 'sort_order'])]
class TeamTie extends Model
{
    /** 對手隊名沒填時存的值 */
    public const UNKNOWN_TEAM = '隊名不詳';

    protected function casts(): array
    {
        return [
            'points_manual' => 'boolean',
            'opponent_roster' => 'array',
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
     * @return HasMany<Matchup, $this>
     */
    public function rubbers(): HasMany
    {
        return $this->hasMany(Matchup::class)->orderBy('rubber_no')->orderBy('sort_order');
    }

    /**
     * true 勝、false 敗、null 平手或未完成。
     */
    public function won(): ?bool
    {
        return $this->our_points === $this->their_points ? null : $this->our_points > $this->their_points;
    }
}
