<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Временный пароль при одобрении заявки волонтёра. Не ставится в очередь, в БД в открытом виде не хранится. */
class TemporaryPasswordMail extends Mailable
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ваш доступ к EcoCity');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.temporary-password');
    }
}
