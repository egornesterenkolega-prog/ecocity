<?php

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case RegistrationOpen = 'registration_open';
    case RegistrationClosed = 'registration_closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.event_status.'.$this->value);
    }

    /** @return list<self> допустимые переходы (без учёта дополнительных условий) */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::RegistrationOpen, self::Cancelled],
            self::RegistrationOpen => [self::Draft, self::RegistrationClosed, self::Cancelled],
            self::RegistrationClosed => [self::RegistrationOpen, self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'badge-muted',
            self::RegistrationOpen => 'badge-success',
            self::RegistrationClosed => 'badge-warning',
            self::Completed => 'badge-info',
            self::Cancelled => 'badge-danger',
        };
    }
}
