<?php

namespace App\Enums;

/** Статусы заявки на вступление в команду. */
enum JoinRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Revoked = 'revoked';      // «Отозвана» — самим пользователем
    case Cancelled = 'cancelled';  // «Аннулирована» — автоматически

    public function label(): string
    {
        return __('enums.join_request_status.'.$this->value);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return $this === self::Pending
            ? [self::Approved, self::Rejected, self::Revoked, self::Cancelled]
            : [];
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-warning',
            self::Approved => 'badge-success',
            self::Rejected => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
