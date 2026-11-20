<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $username
 * @property string $name
 * @property string $email
 * @property string|null $avatar_path
 * @property string|null $bio
 * @property string|null $blade
 * @property string|null $forehand_rubber
 * @property string|null $backhand_rubber
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['username', 'name', 'email', 'password', 'avatar_path', 'bio', 'blade', 'forehand_rubber', 'backhand_rubber'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'avatar_path'])]
#[Appends(['avatar'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        // 刪除帳號時一併刪掉照片與頭像檔案（資料庫 cascade 不會觸發 model 事件）
        static::deleting(function (User $user) {
            $user->tournaments()->each(fn (Tournament $tournament) => $tournament->delete());

            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * 系統路徑用到的字，不能當帳號代稱。
     */
    public const array RESERVED_USERNAMES = [
        'admin', 'administrator', 'api', 'app', 'auth', 'dashboard', 'help', 'home', 'login', 'logout',
        'me', 'null', 'photos', 'register', 'root', 'settings', 'storage', 'support', 'system',
        'tournaments', 'undefined', 'user', 'users', 'www',
    ];

    /**
     * 標籤庫：用過的標籤都會留在這裡，之後編輯賽事時可以直接從選單挑。
     *
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class)->orderBy('name');
    }

    /**
     * @return HasMany<Tournament, $this>
     */
    public function tournaments(): HasMany
    {
        return $this->hasMany(Tournament::class);
    }

    /**
     * 別人開給我共同編輯的賽事。
     *
     * @return BelongsToMany<Tournament, $this>
     */
    public function collaboratingTournaments(): BelongsToMany
    {
        return $this->belongsToMany(Tournament::class, 'tournament_collaborators')->withTimestamps();
    }

    /**
     * 頭像網址；沒上傳時為 null，前端顯示名字縮寫。
     *
     * @return Attribute<string|null, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(
            fn () => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null,
        );
    }
}
