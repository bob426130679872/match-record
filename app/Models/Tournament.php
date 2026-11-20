<?php

namespace App\Models;

use App\Enums\TournamentCategory;
use Database\Factories\TournamentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property string|null $venue
 * @property TournamentCategory $category
 * @property string|null $result_label
 * @property string|null $team_name 團體賽的我方隊名
 * @property list<string>|null $roster 參賽選手名單
 * @property string|null $summary
 * @property bool $is_public
 * @property int $lock_version 每次存檔 +1，防止共編時互相覆蓋
 * @property int|null $cover_photo_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Photo|null $coverPhoto
 * @property-read int|null $wins_count  PlayerStats::withRecord() 才有（單打）
 * @property-read int|null $losses_count
 * @property-read int|null $doubles_wins_count
 * @property-read int|null $doubles_losses_count
 */
#[Fillable(['title', 'starts_on', 'ends_on', 'venue', 'category', 'result_label', 'team_name', 'roster', 'summary', 'is_public', 'cover_photo_id'])]
class Tournament extends Model
{
    /** @use HasFactory<TournamentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // 資料庫 cascade 不會觸發 Photo 的刪檔事件，照片都放在同一個資料夾，整個刪掉
        static::deleting(function (Tournament $tournament) {
            Storage::disk(Photo::DISK)->deleteDirectory($tournament->photoDirectory());
            Storage::disk(TournamentDocument::DISK)->deleteDirectory($tournament->documentDirectory());
        });
    }

    public function photoDirectory(): string
    {
        return "tournaments/{$this->id}";
    }

    public function documentDirectory(): string
    {
        return "documents/tournaments/{$this->id}";
    }

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'category' => TournamentCategory::class,
            'is_public' => 'boolean',
            'roster' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 個人賽的對戰（不含團體賽各點）。
     *
     * @return HasMany<Matchup, $this>
     */
    public function matchups(): HasMany
    {
        return $this->hasMany(Matchup::class)->whereNull('team_tie_id')->orderBy('sort_order');
    }

    /**
     * 所有單場，包含團體賽各點，統計用。
     *
     * @return HasMany<Matchup, $this>
     */
    public function allMatchups(): HasMany
    {
        return $this->hasMany(Matchup::class);
    }

    /**
     * 共同編輯者（不含建立者）。
     *
     * @return BelongsToMany<User, $this>
     */
    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tournament_collaborators')
            ->withPivot('added_by')
            ->withTimestamps()
            ->orderBy('tournament_collaborators.id');
    }

    /**
     * 建立者或共同編輯者。
     */
    public function isEditableBy(User $user): bool
    {
        return $user->id === $this->user_id
            || $this->collaborators()->whereKey($user->id)->exists();
    }

    /**
     * 參賽項目（例如大專男單、社會團體），各自有隊名、成績與標籤。
     *
     * @return HasMany<TournamentEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(TournamentEntry::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<TeamTie, $this>
     */
    public function teamTies(): HasMany
    {
        return $this->hasMany(TeamTie::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Photo, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<TournamentDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(TournamentDocument::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<Photo, $this>
     */
    public function coverPhoto(): BelongsTo
    {
        return $this->belongsTo(Photo::class, 'cover_photo_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true);
    }

    /**
     * 封面被刪掉或還沒設定時，改用排序第一張照片（沒有照片就清空）。
     * 上傳與刪除照片後呼叫，讓卡片列表只需要載入 coverPhoto。
     */
    public function ensureCover(): void
    {
        if ($this->cover_photo_id !== null && $this->photos()->whereKey($this->cover_photo_id)->exists()) {
            return;
        }

        $this->update(['cover_photo_id' => $this->photos()->value('id')]);
    }
}
