<?php

namespace App\Enums;

enum ParticipationFormat: string
{
    case Individual = 'individual';
    case Team = 'team';

    public function label(): string
    {
        return __('enums.participation_format.'.$this->value);
    }
}
