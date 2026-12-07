<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VolunteerApplication;

class VolunteerApplicationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function review(User $actor, VolunteerApplication $application): bool
    {
        return $actor->isAdmin();
    }
}
