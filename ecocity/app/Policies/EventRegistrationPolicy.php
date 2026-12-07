<?php

namespace App\Policies;

use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;

class EventRegistrationPolicy
{
    /** Отмена регистрации: капитан этой команды или администратор. */
    public function cancel(User $user, EventRegistration $registration): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        $team = Team::query()->find($registration->team_id);

        return $team !== null && $user->isCaptainOf($team);
    }
}
