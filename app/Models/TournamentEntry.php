<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * 參賽項目：一場賽事裡參加的一個組別（例如「大專男單」「社會團體」），
 * 各自記隊名、成績與標籤。個人對戰與團體對決可以掛在項目底下。
 *
 * @property int $id
 * @property int $tournament_id
 * @property string $name
 * @property string|null $team_name
 * @property string|null $result
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'team_name', 'result', 'sort_order'])]
class TournamentEntry extends Model
{
    /** 參賽項目名稱沒填時存的值 */
    public const UNKNOWN_NAME = '項目不詳';

    /**
     * @return BelongsTo<Tournament, $this>
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'entry_tag')->orderBy('tags.name');
    }

    /**
     * @return array{id: int, name: string, team_name: string|null, result: string|null, tags: list<string>}
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'team_name' => $this->team_name,
            'result' => $this->result,
            'tags' => array_values($this->tags->pluck('name')->all()),
        ];
    }
}
