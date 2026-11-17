<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * 賽事相簿照片。只存處理過的版本（已轉正、去除 EXIF／GPS），不保留原檔。
 *
 * @property int $id
 * @property int $tournament_id
 * @property string $display_path
 * @property string $thumb_path
 * @property int $width
 * @property int $height
 * @property string|null $caption
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tournament $tournament
 */
#[Fillable(['display_path', 'thumb_path', 'width', 'height', 'caption', 'sort_order'])]
class Photo extends Model
{
    public const string DISK = 'public';

    protected static function booted(): void
    {
        static::deleted(function (Photo $photo) {
            Storage::disk(self::DISK)->delete([$photo->display_path, $photo->thumb_path]);
        });
    }

    /**
     * @return BelongsTo<Tournament, $this>
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function url(): string
    {
        return Storage::disk(self::DISK)->url($this->display_path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk(self::DISK)->url($this->thumb_path);
    }

    /**
     * @return array{id: int, url: string, thumb_url: string, width: int, height: int, caption: string|null}
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'thumb_url' => $this->thumbUrl(),
            'width' => $this->width,
            'height' => $this->height,
            'caption' => $this->caption,
        ];
    }
}
