<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use App\Support\Dt;
use Illuminate\Support\Facades\DB;

/**
 * Регистрация команд на мероприятия: места, лист ожидания, изменение состава (разделы 8.1–8.5).
 *
 * Порядок блокировок (во избежание взаимных блокировок): команда -> мероприятие(я) по возрастанию id.
 * Все публичные методы выполняются в транзакции; внутренние (process*, apply*) вызываются внутри неё.
 */
class EventRegistrationService
{
    public function __construct(
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
    ) {}

    // ---------------------------------------------------------------- места

    public function occupiedSeats(Event $event): int
    {
        return (int) EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->sum('members_count');
    }

    public function availableSeats(Event $event): int
    {
        return max(0, $event->capacity - $this->occupiedSeats($event));
    }

    // ---------------------------------------------------------------- регистрация

    public function register(Team $team, Event $event, User $actor): EventRegistration
    {
        return $this->create($team, $event, $actor, waitlist: false);
    }

    public function joinWaitlist(Team $team, Event $event, User $actor): EventRegistration
    {
        return $this->create($team, $event, $actor, waitlist: true);
    }

    private function create(Team $team, Event $event, User $actor, bool $waitlist): EventRegistration
    {
        return DB::transaction(function () use ($team, $event, $actor, $waitlist) {
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
            // SELECT ... FOR UPDATE по мероприятию: проверка мест и подтверждение атомарны
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if (! $actor->isCaptainOf($team)) {
                throw BusinessRuleException::message('not_captain');
            }
            $this->guardRegistrable($team, $event);

            $size = $team->activeMembers()->count();
            $available = $this->availableSeats($event);

            $reg = new EventRegistration;
            $reg->event_id = $event->id;
            $reg->team_id = $team->id;
            $reg->members_count = $size;
            $reg->registered_by = $actor->id;

            if (! $waitlist) {
                if ($size > $available) {
                    throw BusinessRuleException::message('not_enough_seats', ['required' => $size, 'available' => $available]);
                }
                $reg->status = RegistrationStatus::Confirmed;
                $reg->confirmed_at = now();
                $reg->save();
                $this->snapshot($reg, $team);
                $this->audit->log('registration.created', $reg, null, $this->auditData($reg));
                $this->notifier->send($this->notifier->teamUsers($team), 'registration_confirmed',
                    ['team' => $team->name, 'event' => $event->title], route('events.show', $event));
            } else {
                if ($size <= $available) {
                    throw BusinessRuleException::message('waitlist_not_needed');
                }
                $reg->status = RegistrationStatus::Waitlist;
                $reg->queued_at = now();
                $reg->save();
                $this->audit->log('registration.waitlisted', $reg, null, $this->auditData($reg));
            }

            return $reg;
        }, 3);
    }

    /** Общие правила (8.1): статус+период, повтор, минимум участников, пересечение по времени. */
    private function guardRegistrable(Team $team, Event $event): void
    {
        if ($team->isDisbanded()) {
            throw BusinessRuleException::message('team_not_found');
        }
        if ($event->status !== EventStatus::RegistrationOpen) {
            throw BusinessRuleException::message('registration_closed', ['event' => $event->title]);
        }
        $now = now();
        if ($now->lt($event->registration_starts_at)) {
            throw BusinessRuleException::message('registration_not_started', [
                'event' => $event->title, 'datetime' => Dt::format($event->registration_starts_at),
            ]);
        }
        // Проверка времени при КАЖДОЙ операции — независимо от того, запущен ли планировщик.
        if ($now->gte($event->registration_ends_at)) {
            throw BusinessRuleException::message('registration_closed', ['event' => $event->title]);
        }
        $duplicate = EventRegistration::query()
            ->where('event_id', $event->id)->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())->exists();
        if ($duplicate) {
            throw BusinessRuleException::message('registration_duplicate', ['team' => $team->name]);
        }
        if ($team->activeMembers()->count() < (int) config('ecocity.min_team_size')) {
            throw BusinessRuleException::message('team_too_small', ['min' => config('ecocity.min_team_size')]);
        }
        if ($other = $this->overlappingEvent($team, $event)) {
            throw BusinessRuleException::message('registration_overlap', ['team' => $team->name, 'event' => $other->title]);
        }
    }

    /** Другое мероприятие с действующей регистрацией команды, время которого пересекается. */
    private function overlappingEvent(Team $team, Event $event, ?int $exceptRegistrationId = null): ?Event
    {
        return Event::query()
            ->whereKeyNot($event->id)
            ->where('starts_at', '<', $event->ends_at)
            ->where('ends_at', '>', $event->starts_at)
            ->whereHas('registrations', function ($q) use ($team, $exceptRegistrationId) {
                $q->where('team_id', $team->id)->whereIn('status', RegistrationStatus::activeValues());
                if ($exceptRegistrationId) {
                    $q->whereKeyNot($exceptRegistrationId);
                }
            })
            ->orderBy('starts_at')
            ->first();
    }

    // ---------------------------------------------------------------- отмена / исключение

    /**
     * Отмена регистрации капитаном (только пока регистрация открыта) или исключение администратором (с причиной).
     */
    public function cancel(EventRegistration $registration, User $actor, ?string $reason = null): EventRegistration
    {
        return DB::transaction(function () use ($registration, $actor, $reason) {
            $fresh = EventRegistration::query()->findOrFail($registration->id);
            $team = Team::query()->whereKey($fresh->team_id)->lockForUpdate()->firstOrFail();
            $event = Event::query()->whereKey($fresh->event_id)->lockForUpdate()->firstOrFail();
            $reg = EventRegistration::query()->whereKey($fresh->id)->lockForUpdate()->firstOrFail();

            if (! $reg->status->isActive()) {
                throw BusinessRuleException::message('registration_not_active');
            }
            $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
            $old = $this->auditData($reg);

            if ($actor->isAdmin()) {
                if ($event->status->isFinal()) {
                    throw BusinessRuleException::message('registration_changes_unavailable');
                }
                if (mb_strlen(trim((string) $reason)) < 10) {
                    throw BusinessRuleException::message('reason_required');
                }
                $reg->status = RegistrationStatus::RemovedByAdmin;
            } else {
                if (! $actor->isCaptainOf($team)) {
                    throw BusinessRuleException::message('not_captain');
                }
                if ($event->status !== EventStatus::RegistrationOpen) {
                    throw BusinessRuleException::message('cancel_closed_registration');
                }
                $reg->status = RegistrationStatus::CancelledByTeam;
            }
            $reg->cancelled_at = now();
            $reg->cancel_reason = $reason ? mb_substr(trim($reason), 0, 500) : null;
            $reg->save();
            $this->audit->log('registration.cancelled', $reg, $old, $this->auditData($reg));

            if ($reg->status === RegistrationStatus::RemovedByAdmin) {
                $this->notifier->send($this->notifier->teamUsers($team), 'team_removed_by_admin', [
                    'team' => $team->name, 'event' => $event->title, 'reason' => $reg->cancel_reason,
                ], route('events.show', $event));
            }
            if ($wasConfirmed) {
                $this->processWaitlist($event);
            }

            return $reg;
        }, 3);
    }

    // ---------------------------------------------------------------- лист ожидания

    /**
     * Обработка листа ожидания (FIFO). Вызывать ВНУТРИ транзакции, когда строка мероприятия уже заблокирована,
     * после любого освобождения мест (отмена, исключение, выход участника, увеличение лимита).
     */
    public function processWaitlist(Event $event): void
    {
        $event->refresh();
        if ($event->status !== EventStatus::RegistrationOpen) {
            return;
        }
        $available = $this->availableSeats($event);

        $waiting = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlist->value)
            ->orderBy('queued_at')->orderBy('id')
            ->lockForUpdate()
            ->with('team')
            ->get();

        foreach ($waiting as $reg) {
            $team = $reg->team;
            if ($team->isDisbanded()) {
                $reg->status = RegistrationStatus::CancelledByTeam;
                $reg->cancelled_at = now();
                $reg->save();

                continue;
            }
            $size = $team->activeMembers()->count();
            if ($size > 0 && $size !== $reg->members_count) {
                $reg->members_count = $size;
                $reg->save();
            }
            // команда, которая не подходит, сохраняет позицию — идём дальше
            if ($size < (int) config('ecocity.min_team_size') || $size > $available) {
                continue;
            }
            if ($this->overlappingEvent($team, $event, $reg->id)) {
                continue;
            }
            $old = $this->auditData($reg);
            $reg->status = RegistrationStatus::Confirmed;
            $reg->confirmed_at = now();
            $reg->save();
            $this->snapshot($reg, $team);
            $available -= $size;
            $this->audit->log('registration.confirmed_from_waitlist', $reg, $old, $this->auditData($reg), null, true);
            $this->notifier->send($this->notifier->teamUsers($team), 'registration_confirmed_waitlist',
                ['team' => $team->name, 'event' => $event->title], route('events.show', $event));
        }
    }

    /** Закрытие регистрации: весь лист ожидания «истекает», капитаны получают уведомление. Внутри транзакции. */
    public function expireWaitlist(Event $event): void
    {
        $waiting = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlist->value)
            ->with('team')->lockForUpdate()->get();

        foreach ($waiting as $reg) {
            $old = $this->auditData($reg);
            $reg->status = RegistrationStatus::WaitlistExpired;
            $reg->cancelled_at = now();
            $reg->save();
            $this->audit->log('registration.waitlist_expired', $reg, $old, $this->auditData($reg), null, true);
            $captain = User::query()->whereIn('id', $reg->team->captainMembership()->select('user_id'))->get();
            $this->notifier->send($captain, 'waitlist_expired', ['team' => $reg->team->name, 'event' => $event->title], route('events.show', $event));
        }
    }

    /**
     * Отмена мероприятия: все действующие регистрации -> «Отменена в связи с отменой мероприятия».
     * Возвращает пользователей, которых нужно уведомить (участники команд с действующей регистрацией).
     *
     * @return \Illuminate\Support\Collection<int,User>
     */
    public function cancelAllForEvent(Event $event): \Illuminate\Support\Collection
    {
        $regs = EventRegistration::query()
            ->where('event_id', $event->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->lockForUpdate()->get();

        $teamIds = $regs->pluck('team_id');
        foreach ($regs as $reg) {
            $old = $this->auditData($reg);
            $reg->status = RegistrationStatus::EventCancelled;
            $reg->cancelled_at = now();
            $reg->save();
            $this->audit->log('registration.event_cancelled', $reg, $old, $this->auditData($reg));
        }

        return User::query()
            ->whereIn('id', \App\Models\TeamMember::query()->whereIn('team_id', $teamIds)->whereNull('left_at')->select('user_id'))
            ->get();
    }

    // ---------------------------------------------------------------- изменение состава (8.4)

    /**
     * Проверка ДО изменения состава команды. Бросает BusinessRuleException, если операция запрещена.
     * $delta: +1 — добавление участника, -1 — уход участника, -N — расформирование (см. assertDisbandAllowed).
     */
    public function assertMembershipChangeAllowed(Team $team, int $delta): void
    {
        $regs = $this->confirmedRegistrationsWithLockedEvents($team);
        $newSize = $team->activeMembers()->count() + $delta;

        foreach ($regs as $reg) {
            $event = $reg->event;
            if ($event->status === EventStatus::RegistrationClosed) {
                throw BusinessRuleException::message('membership_closed_registration', ['event' => $event->title]);
            }
            if ($event->status !== EventStatus::RegistrationOpen) {
                continue; // «Завершено» и «Отменено» на изменение состава не влияют
            }
            if ($delta > 0) {
                $available = $this->availableSeats($event);
                if ($available < $delta) {
                    throw BusinessRuleException::message('membership_over_capacity', ['event' => $event->title, 'available' => $available, 'required' => $delta]);
                }
            } elseif ($delta < 0 && $newSize < (int) config('ecocity.min_team_size')) {
                throw BusinessRuleException::message('team_too_small', ['min' => config('ecocity.min_team_size')]);
            }
        }
    }

    /** Расформирование: блокируется только подтверждённой регистрацией с закрытой регистрацией. */
    public function assertDisbandAllowed(Team $team): void
    {
        foreach ($this->confirmedRegistrationsWithLockedEvents($team) as $reg) {
            if ($reg->event->status === EventStatus::RegistrationClosed) {
                throw BusinessRuleException::message('membership_closed_registration', ['event' => $reg->event->title]);
            }
        }
    }

    /** ПОСЛЕ изменения состава: синхронизировать снимок/размер и обработать лист ожидания. */
    public function applyMembershipChange(Team $team): void
    {
        $size = $team->activeMembers()->count();
        if ($size === 0) {
            return;
        }
        $regs = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->with('event')->orderBy('event_id')->get();

        foreach ($regs as $reg) {
            $event = $reg->event;
            if ($reg->status === RegistrationStatus::Waitlist) {
                $reg->members_count = $size;
                $reg->save();

                continue;
            }
            if ($event->status !== EventStatus::RegistrationOpen) {
                continue; // снимок зафиксирован
            }
            $shrunk = $size < $reg->members_count;
            $reg->members_count = $size;
            $reg->save();
            $this->snapshot($reg, $team);
            if ($shrunk) {
                $this->processWaitlist($event);
            }
        }
    }

    /** Расформирование команды: действующие регистрации на открытые мероприятия отменяются, лист ожидания обрабатывается. */
    public function cancelRegistrationsOfDisbandedTeam(Team $team): void
    {
        $regs = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->with('event')->orderBy('event_id')->lockForUpdate()->get();

        foreach ($regs as $reg) {
            if ($reg->event->status !== EventStatus::RegistrationOpen) {
                continue;
            }
            $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
            $old = $this->auditData($reg);
            $reg->status = RegistrationStatus::CancelledByTeam;
            $reg->cancelled_at = now();
            $reg->cancel_reason = __('messages.team_disbanded_reason');
            $reg->save();
            $this->audit->log('registration.cancelled', $reg, $old, $this->auditData($reg));
            if ($wasConfirmed) {
                $this->processWaitlist($reg->event);
            }
        }
    }

    // ---------------------------------------------------------------- снимок состава

    /** Приводит снимок состава подтверждённой регистрации к текущему составу команды (сохраняя отметки). */
    public function snapshot(EventRegistration $reg, Team $team): void
    {
        $userIds = $team->activeMembers()->pluck('user_id')->all();
        RegistrationMember::query()->where('registration_id', $reg->id)->whereNotIn('user_id', $userIds)->delete();
        $existing = RegistrationMember::query()->where('registration_id', $reg->id)->pluck('user_id')->all();
        $rows = [];
        foreach (array_diff($userIds, $existing) as $uid) {
            $rows[] = ['registration_id' => $reg->id, 'user_id' => $uid, 'attended' => null];
        }
        if ($rows) {
            RegistrationMember::query()->insert($rows);
        }
    }

    // ---------------------------------------------------------------- вспомогательное

    /** Подтверждённые регистрации команды; строки мероприятий блокируются по возрастанию id. */
    private function confirmedRegistrationsWithLockedEvents(Team $team): \Illuminate\Support\Collection
    {
        $regs = EventRegistration::query()
            ->where('team_id', $team->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->orderBy('event_id')->get();
        if ($regs->isEmpty()) {
            return $regs;
        }
        $events = Event::query()->whereIn('id', $regs->pluck('event_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($regs as $reg) {
            $reg->setRelation('event', $events[$reg->event_id]);
        }

        return $regs;
    }

    /** @return array<string,mixed> */
    private function auditData(EventRegistration $reg): array
    {
        return [
            'event_id' => $reg->event_id, 'team_id' => $reg->team_id,
            'status' => $reg->status->value, 'members_count' => $reg->members_count,
        ];
    }
}
