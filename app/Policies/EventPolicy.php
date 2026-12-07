<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** Черновик виден только администратору; для остальных — 404. */
    public function view(?User $user, Event $event): Response|bool
    {
        if ($event->status === EventStatus::Draft && ! $user?->isAdmin()) {
            return Response::denyAsNotFound();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Удаление — только администратор и только черновик. */
    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin() && $event->status === EventStatus::Draft;
    }

    public function changeStatus(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function markAttendance(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Регистрация команды (и лист ожидания): только капитан своей команды. */
    public function register(User $user, Event $event): bool
    {
        $team = $user->currentTeam();

        return ! $user->isAdmin() && $team !== null && $user->isCaptainOf($team);
    }
}
