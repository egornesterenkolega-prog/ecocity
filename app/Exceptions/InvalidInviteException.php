<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Недействительное приглашение: всегда 404 с одним и тем же сообщением (причина не раскрывается). */
class InvalidInviteException extends BusinessRuleException
{
    public static function make(): static
    {
        return new static(__('messages.invite_invalid'));
    }

    public function render(Request $request): Response
    {
        return response()->view('errors.404', ['message' => $this->getMessage()], 404);
    }
}
