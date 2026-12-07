<?php

namespace App\Support;

class Phone
{
    /**
     * Приводит номер к виду +77011234567. Возвращает null, если номер не распознан.
     * Форматы: +7 (701) 123-45-67, 87011234567, 7 701 123 45 67, +77011234567, 7011234567.
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '' || $digits === null) {
            return null;
        }
        if (strlen($digits) === 11 && ($digits[0] === '8' || $digits[0] === '7')) {
            $digits = '7'.substr($digits, 1);
        } elseif (strlen($digits) === 10) {
            $digits = '7'.$digits;
        } else {
            return null;
        }

        return '+'.$digits;
    }

    /** +77011234567 → +7 (701) 123-45-67 */
    public static function format(?string $normalized): string
    {
        if ($normalized === null || ! preg_match('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', $normalized, $m)) {
            return (string) $normalized;
        }

        return sprintf('+7 (%s) %s-%s-%s', $m[1], $m[2], $m[3], $m[4]);
    }
}
