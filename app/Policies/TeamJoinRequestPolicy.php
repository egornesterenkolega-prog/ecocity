<?php

namespace App\Policies;

use App\Models\TeamJoinRequest;
use App\Models\User;

class TeamJoinRequestPolicy
{
    /** Отозвать может только автор. */
    public function revoke(User $user, TeamJoinRequest $request): bool
    {
        return $request->user_id === $user->id;
    }

    /** Одобрить/отклонить — капитан команды, в которую подана заявка. */
    public function decide(User $user, TeamJoinRequest $request): bool
    {
        return $user->isCaptainOf($request->team);
    }
}
