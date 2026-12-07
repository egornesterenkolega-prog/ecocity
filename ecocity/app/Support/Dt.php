<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Время хранится в БД в UTC, показывается и вводится в Asia/Almaty (config('ecocity.display_timezone')).
 */
class Dt
{
    public static function tz(): string
    {
        return config('ecocity.display_timezone');
    }

    public static function format(?CarbonInterface $dt, ?string $format = null): string
    {
        if ($dt === null) {
            return '';
        }

        return Carbon::instance($dt)->setTimezone(self::tz())->format($format ?? config('ecocity.display_format'));
    }

    public static function date(?CarbonInterface $dt): string
    {
        return self::format($dt, 'd.m.Y');
    }

    /** Значение для <input type="datetime-local"> (Asia/Almaty). */
    public static function forInput(?CarbonInterface $dt): string
    {
        return $dt ? Carbon::instance($dt)->setTimezone(self::tz())->format('Y-m-d\TH:i') : '';
    }

    /** Разбор введённого пользователем значения (Asia/Almaty) в UTC. */
    public static function parseInput(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value, self::tz())->utc();
    }

    /** «Сейчас», задаваемое в тестах через Carbon::setTestNow. */
    public static function now(): Carbon
    {
        return Carbon::now('UTC');
    }
}
