<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Операция запрещена бизнес-правилами. Операция НЕ выполняется, пользователю
 * показывается сообщение (см. bootstrap/app.php — рендерится как redirect back + flash «error»).
 */
class BusinessRuleException extends RuntimeException
{
    /** @param array<string,mixed> $replace */
    public static function message(string $key, array $replace = []): static
    {
        return new static(__('messages.'.$key, $replace));
    }
}
