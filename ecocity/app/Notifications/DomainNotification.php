<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Универсальное внутреннее уведомление (канал database).
 * Чтобы добавить новое событие — достаточно вызвать Notifier::send() с новым $kind и текстом из lang/ru/notifications.php.
 */
class DomainNotification extends Notification
{
    public function __construct(
        public readonly string $kind,
        public readonly string $message,
        public readonly ?string $url = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string,mixed> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'message' => $this->message, 'url' => $this->url];
    }
}
