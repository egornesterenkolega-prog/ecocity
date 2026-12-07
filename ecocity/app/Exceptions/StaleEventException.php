<?php

namespace App\Exceptions;

/** Оптимистическая блокировка: мероприятие изменено другим пользователем. */
class StaleEventException extends BusinessRuleException
{
    public static function make(): static
    {
        return new static(__('messages.optimistic_lock'));
    }
}
