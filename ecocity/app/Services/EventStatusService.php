<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Жизненный цикл мероприятия (раздел 7.5). Любой другой переход блокируется на сервере. */
class EventStatusService
{
    public function __construct(
        private readonly EventRegistrationService $registrations,
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
        private readonly StatsService $stats,
    ) {}

    /** Допустимые для ТЕКУЩЕГО состояния переходы (для формы администратора; условия учитываются). @return list<EventStatus> */
    public function availableTransitions(Event $event): array
    {
        return array_values(array_filter(
            $event->status->allowedTransitions(),
            function (EventStatus $to) use ($event) {
                try {
                    $this->guardConditions($event, $to, str_repeat('x', 20), false);

                    return true;
                } catch (BusinessRuleException) {
                    return false;
                }
            }
        ));
    }

    /**
     * @param  User|null  $actor  null = «Система»
     */
    public function transition(Event $event, EventStatus $to, ?User $actor, ?string $comment = null): Event
    {
        return DB::transaction(function () use ($event, $to, $actor, $comment) {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $from = $event->status;

            if (! $from->canTransitionTo($to)) {
                throw BusinessRuleException::message('invalid_transition', ['from' => $from->label(), 'to' => $to->label()]);
            }
            $this->guardConditions($event, $to, $comment, $actor === null);

            $event->status = $to;
            if ($to === EventStatus::Cancelled) {
                $event->cancel_reason = trim((string) $comment);
            }
            $event->version = $event->version + 1;
            $event->save();

            $h = new EventStatusHistory;
            $h->event_id = $event->id;
            $h->from_status = $from;
            $h->to_status = $to;
            $h->changed_by = $actor?->id;
            $h->comment = $comment !== null ? trim($comment) : null;
            $h->created_at = now();
            $h->save();

            $this->audit->log('event.status_changed', $event, ['status' => $from->value], ['status' => $to->value, 'comment' => $comment], $actor, $actor === null);

            match ($to) {
                EventStatus::RegistrationClosed => $this->registrations->expireWaitlist($event),
                EventStatus::Cancelled => $this->onCancelled($event),
                default => null,
            };

            // Любая смена статуса сбрасывает кэш статистики
            $this->stats->forget();

            return $event;
        }, 3);
    }

    /** Команда events:close-registrations: закрыть регистрацию у мероприятий с истёкшим периодом. Идемпотентна. */
    public function closeDueRegistrations(): int
    {
        $ids = Event::query()
            ->where('status', EventStatus::RegistrationOpen->value)
            ->where('registration_ends_at', '<=', now())
            ->pluck('id');

        $n = 0;
        foreach ($ids as $id) {
            try {
                $this->transition(Event::query()->findOrFail($id), EventStatus::RegistrationClosed, null, null);
                $n++;
            } catch (BusinessRuleException) {
                // статус уже изменился другим процессом — пропускаем
            }
        }

        return $n;
    }

    // ----------------------------------------------------------------

    private function guardConditions(Event $event, EventStatus $to, ?string $comment, bool $system): void
    {
        $from = $event->status;
        $now = now();

        switch (true) {
            case $to === EventStatus::Cancelled:
                if (mb_strlen(trim((string) $comment)) < 10) {
                    throw BusinessRuleException::message('cancel_reason_required');
                }
                break;
            case $from === EventStatus::Draft && $to === EventStatus::RegistrationOpen:
                if ($event->registration_ends_at->lte($now)) {
                    throw BusinessRuleException::message('open_registration_period_over');
                }
                break;
            case $from === EventStatus::RegistrationOpen && $to === EventStatus::Draft:
                if ($event->registrations()->exists()) {
                    throw BusinessRuleException::message('draft_has_registrations');
                }
                break;
            case $from === EventStatus::RegistrationOpen && $to === EventStatus::RegistrationClosed:
                if ($system && $event->registration_ends_at->gt($now)) {
                    throw BusinessRuleException::message('close_not_due');
                }
                break;
            case $from === EventStatus::RegistrationClosed && $to === EventStatus::RegistrationOpen:
                if ($event->starts_at->lte($now) || $event->registration_ends_at->lte($now)) {
                    throw BusinessRuleException::message('reopen_conditions');
                }
                break;
            case $from === EventStatus::RegistrationClosed && $to === EventStatus::Completed:
                if ($event->ends_at->gt($now)) {
                    throw BusinessRuleException::message('complete_before_end');
                }
                break;
        }
    }

    private function onCancelled(Event $event): void
    {
        $users = $this->registrations->cancelAllForEvent($event);
        $this->notifier->send($users, 'event_cancelled', ['event' => $event->title, 'reason' => $event->cancel_reason], route('events.show', $event));
        foreach ($users as $user) {
            // отправка через очередь (ShouldQueue, драйвер database); письмо уходит после фиксации транзакции
            Mail::to($user->email)->queue(new EventCancelledMail($event->id, $event->title, (string) $event->cancel_reason, $user->name));
        }
    }
}
