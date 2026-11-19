<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * 賽事相關文件。原檔原樣保存在不對外的 local disk，只能透過下載路由取得。
 *
 * @property int $id
 * @property int $tournament_id
 * @property int|null $uploaded_by
 * @property string $name 原始檔名，下載時沿用
 * @property string $path
 * @property string $mime_type
 * @property int $size bytes
 * @property bool $is_public 公開賽事頁是否列出、訪客能否下載
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tournament $tournament
 */
#[Fillable(['uploaded_by', 'name', 'path', 'mime_type', 'size', 'is_public', 'sort_order'])]
class TournamentDocument extends Model
{
    public const string DISK = 'local';

    protected static function booted(): void
    {
        static::deleted(function (TournamentDocument $document) {
            Storage::disk(self::DISK)->delete($document->path);
        });
    }

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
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
     * @return array{id: int, name: string, size: int, mime_type: string, is_public: bool, url: string, uploaded_at: string|null}
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'size' => $this->size,
            'mime_type' => $this->mime_type,
            'is_public' => $this->is_public,
            'url' => route('documents.download', $this),
            'uploaded_at' => $this->created_at?->toDateString(),
        ];
    }
}
