<?php

namespace App\Models;

use App\Enums\MatchFormat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 一場對戰：個人賽的一場，或團體賽的一點（team_tie_id 有值）。
 * 勝敗存在 won；有局數時由局數決定（大比分平手是未完賽，won 為 null、不列入統計），比分不詳時只記勝敗。
 * 團體賽的點可以只記部分資料：沒記勝負的（won 為 null）不列入統計，沒記對手的 opponent_name 是 null。
 *
 * @property int $id
 * @property int $tournament_id
 * @property int|null $team_tie_id
 * @property int|null $tournament_entry_id 所屬參賽項目；團體賽的點跟著團體對決
 * @property int|null $rubber_no
 * @property MatchFormat $format
 * @property string|null $stage
 * @property bool $involves_owner
 * @property string|null $teammates
 * @property string|null $opponent_name 團體賽沒記對手時是 null
 * @property string|null $opponent_hand 對手持拍手（Handedness）
 * @property string|null $opponent_grip 對手持拍方式（Grip）
 * @property string|null $opponent_forehand 對手正手配置（RubberType 的值或自訂文字）
 * @property string|null $opponent_backhand 對手反手配置
 * @property string|null $second_opponent_hand 雙打第二位對手；四欄同上
 * @property string|null $second_opponent_grip
 * @property string|null $second_opponent_forehand
 * @property string|null $second_opponent_backhand
 * @property int|null $our_games 比分不詳時是 null
 * @property int|null $their_games
 * @property bool|null $won 團體賽沒記勝負時是 null
 * @property list<array{0: int, 1: int}>|null $game_scores
 * @property string|null $notes
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'team_tie_id', 'tournament_entry_id', 'rubber_no', 'format', 'stage', 'involves_owner', 'teammates', 'opponent_name',
    'opponent_hand', 'opponent_grip', 'opponent_forehand', 'opponent_backhand',
    'second_opponent_hand', 'second_opponent_grip', 'second_opponent_forehand', 'second_opponent_backhand', 'our_games', 'their_games', 'won', 'game_scores', 'notes', 'sort_order',
])]
class Matchup extends Model
{
    /** 對手姓名沒填時存的值；交手統計不列入 */
    public const UNKNOWN_OPPONENT = '姓名不詳';

    protected function casts(): array
    {
        return [
            'format' => MatchFormat::class,
            'involves_owner' => 'boolean',
            'won' => 'boolean',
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

    public function hasScore(): bool
    {
        return $this->our_games !== null && $this->their_games !== null;
    }
}
