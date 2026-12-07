<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicationRejectedMail extends Mailable
{
    public function __construct(
        public string $name,
        public string $reason,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Заявка волонтёра отклонена');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-rejected');
    }
}
