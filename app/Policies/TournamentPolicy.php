<?php

namespace App\Policies;

use App\Models\Tournament;
use App\Models\User;

/**
 * 建立者與共同編輯者權限相同（含改公開設定、管理共編者），只有建立者能刪除賽事。
 */
class TournamentPolicy
{
    /**
     * 公開賽事任何人都能看；私人賽事只有建立者與共同編輯者。
     */
    public function view(?User $user, Tournament $tournament): bool
    {
        return $tournament->is_public || ($user !== null && $tournament->isEditableBy($user));
    }

    public function update(User $user, Tournament $tournament): bool
    {
        return $tournament->isEditableBy($user);
    }

    public function delete(User $user, Tournament $tournament): bool
    {
        return $user->id === $tournament->user_id;
    }
}
