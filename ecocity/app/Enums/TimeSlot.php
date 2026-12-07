<?php

namespace App\Enums;

enum TimeSlot: string
{
    case WeekdayMorning = 'weekday_morning';
    case WeekdayEvening = 'weekday_evening';
    case Weekend = 'weekend';

    public function label(): string
    {
        return __('enums.time_slot.'.$this->value);
    }
}
