<?php

namespace App\Policies;

use App\Models\Tournament;
use App\Models\User;

class TournamentPolicy
{
    /**
     * 公開賽事任何人都能看；私人賽事只有本人。
     */
    public function view(?User $user, Tournament $tournament): bool
    {
        return $tournament->is_public || $user?->id === $tournament->user_id;
    }

    public function update(User $user, Tournament $tournament): bool
    {
        return $user->id === $tournament->user_id;
    }

    public function delete(User $user, Tournament $tournament): bool
    {
        return $user->id === $tournament->user_id;
    }
}
