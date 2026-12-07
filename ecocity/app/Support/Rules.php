<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class Rules
{
    /** Пароль: не менее 8 символов, минимум одна буква и одна цифра. */
    public static function password(): Password
    {
        return Password::min(8)->letters()->numbers();
    }
}
