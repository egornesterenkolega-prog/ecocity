<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use App\Notifications\DomainNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class Notifier
{
    /**
     * Отправляет уведомление получателям (дубликаты удаляются). Вызывается внутри транзакции изменения
     * данных: при откате транзакции уведомления тоже откатываются (та же БД-связь).
     *
     * @param  iterable<User>|User  $users
     * @param  array<string,mixed>  $replace  подстановки для lang/ru/notifications.php
     */
    public function send(iterable|User $users, string $kind, array $replace = [], ?string $url = null): void
    {
        $collection = $users instanceof User ? collect([$users]) : Collection::make($users);
        $collection = $collection->filter()->unique(fn (User $u) => $u->getKey())->values();
        if ($collection->isEmpty()) {
            return;
        }
        Notification::send($collection, new DomainNotification($kind, __('notifications.'.$kind, $replace), $url));
    }

    /** Пользователи, состоящие сейчас в команде. @return Collection<int,User> */
    public function teamUsers(Team $team): Collection
    {
        return User::query()
            ->whereIn('id', $team->activeMembers()->select('user_id'))
            ->get();
    }
}
