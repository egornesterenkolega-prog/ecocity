<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Team $team): Response|bool
    {
        if ($team->isDisbanded() && ! $user->isAdmin()) {
            return Response::denyAsNotFound();
        }

        return true;
    }

    /** Создать команду: не администратор и не состоит в команде. */
    public function create(User $user): bool
    {
        return ! $user->isAdmin() && ! $this->inTeam($user);
    }

    /** Редактирование и управление: только капитан ЭТОЙ команды (администратор — никогда). */
    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    public function manage(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }

    /** Подать заявку на вступление. */
    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded() && ! $this->inTeam($user);
    }

    /** Покинуть команду: действующий участник этой команды. */
    public function leave(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && TeamMember::query()
            ->where('team_id', $team->id)->where('user_id', $user->id)->whereNull('left_at')->exists();
    }

    /** Вступление по приглашению (ability на уровне класса). */
    public function joinViaInvite(User $user): bool
    {
        return ! $user->isAdmin();
    }

    private function inTeam(User $user): bool
    {
        return TeamMember::query()->where('user_id', $user->id)->whereNull('left_at')->exists();
    }
}
