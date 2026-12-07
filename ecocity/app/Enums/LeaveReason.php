<?php

namespace App\Enums;

enum LeaveReason: string
{
    case Left = 'left';
    case KickedByCaptain = 'kicked_by_captain';
    case KickedByAdmin = 'kicked_by_admin';
    case Blocked = 'blocked';
    case TeamDisbanded = 'team_disbanded';

    public function label(): string
    {
        return __('enums.leave_reason.'.$this->value);
    }
}
