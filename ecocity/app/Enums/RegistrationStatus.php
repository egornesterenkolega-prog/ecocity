<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlist = 'waitlist';
    case CancelledByTeam = 'cancelled_by_team';
    case RemovedByAdmin = 'removed_by_admin';
    case EventCancelled = 'event_cancelled';
    case WaitlistExpired = 'waitlist_expired';

    public function label(): string
    {
        return __('enums.registration_status.'.$this->value);
    }

    /** Действующая регистрация: подтверждена или в листе ожидания. */
    public function isActive(): bool
    {
        return $this === self::Confirmed || $this === self::Waitlist;
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [self::Confirmed->value, self::Waitlist->value];
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Confirmed => 'badge-success',
            self::Waitlist => 'badge-warning',
            default => 'badge-muted',
        };
    }
}
