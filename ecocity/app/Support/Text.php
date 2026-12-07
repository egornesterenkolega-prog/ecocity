<?php

namespace App\Support;

use Illuminate\Support\Str;

class Text
{
    /** Обрезка пробелов и схлопывание повторяющихся пробелов. */
    public static function collapse(?string $s): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $s));
    }

    /** meta description: без HTML, не более 160 символов, обрезка по границе слова + «…». */
    public static function metaDescription(?string $html, int $limit = 160): string
    {
        $plain = self::collapse(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }
        $cut = mb_substr($plain, 0, $limit - 1); // место под «…»
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > 0) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " ,.;:-—").'…';
    }

    public static function lower(string $s): string
    {
        return Str::lower($s);
    }
}
