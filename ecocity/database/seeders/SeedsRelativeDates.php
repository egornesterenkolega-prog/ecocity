<?php

namespace Database\Seeders;

use Illuminate\Support\Carbon;

/** Вспомогательные функции сидеров: все даты считаются от момента запуска (D) в Asia/Almaty и хранятся в UTC. */
trait SeedsRelativeDates
{
    /** «D+$days hh:mm» по Asia/Almaty -> UTC. */
    protected function at(int $days, int $hour = 0, int $minute = 0): Carbon
    {
        return Carbon::now('Asia/Almaty')->addDays($days)->setTime($hour, $minute)->utc();
    }

    /** Момент относительно «сейчас» (UTC). */
    protected function ago(int $days = 0, int $hours = 0): Carbon
    {
        return Carbon::now('UTC')->subDays($days)->subHours($hours);
    }
}
