<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Отмена мероприятия. Через очередь (драйвер database), отправка после фиксации транзакции. */
class EventCancelledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $eventId,
        public string $title,
        public string $reason,
        public string $userName,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Мероприятие отменено: '.$this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.event-cancelled', with: ['url' => route('events.show', $this->eventId)]);
    }
}
