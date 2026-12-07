<?php

/*
 * Все настраиваемые ограничения EcoCity. Значения читаются ТОЛЬКО через config('ecocity.*').
 * Изменение любого значения сразу меняет поведение системы (без правки кода).
 * Намеренно без env(): значения по умолчанию лежат здесь.
 */
return [
    'min_team_size' => 2,
    'max_team_size' => 10,
    'invite_ttl_hours' => 72,
    'invite_max_uses' => 5,
    'reapply_cooldown_hours' => 24,
    'volunteer_form_rate_limit' => 3, // заявок в час с одного IP
    'login_max_attempts' => 5,
    'stats_cache_minutes' => 10,

    // Дополнительные параметры
    'login_lockout_seconds' => 60,
    'attendance_edit_days' => 7,
    'max_event_duration_hours' => 12,
    'max_event_capacity' => 1000,
    'display_timezone' => 'Asia/Almaty',
    'display_format' => 'd.m.Y H:i',
];
