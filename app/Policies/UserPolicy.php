<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function export(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function block(User $actor, User $target): bool
    {
        return $actor->isAdmin();
    }
}
