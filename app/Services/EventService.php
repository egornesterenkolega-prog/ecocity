<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\StaleEventException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Создание, изменение и удаление мероприятий (раздел 7.6). Статус меняется только через EventStatusService. */
class EventService
{
    private const FIELDS = [
        'title', 'direction_id', 'description', 'starts_at', 'ends_at', 'address',
        'capacity', 'registration_starts_at', 'registration_ends_at',
    ];

    public function __construct(
        private readonly EventImageService $images,
        private readonly EventRegistrationService $registrations,
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
    ) {}

    /** @param array<string,mixed> $data */
    public function create(array $data, ?UploadedFile $image, User $admin): Event
    {
        $base = $image ? $this->images->store($image) : null;
        try {
            return DB::transaction(function () use ($data, $base, $admin) {
                $event = new Event;
                $event->fill($data);
                $event->forceFill(['status' => EventStatus::Draft, 'created_by' => $admin->id, 'image' => $base, 'version' => 1]);
                $event->save();
                $this->audit->log('event.created', $event, null, $this->snapshot($event), $admin);

                return $event;
            });
        } catch (\Throwable $e) {
            $this->images->delete($base);
            throw $e;
        }
    }

    /** @param array<string,mixed> $data */
    public function update(Event $event, array $data, ?UploadedFile $image, bool $removeImage, int $version, User $admin): Event
    {
        $newBase = $image ? $this->images->store($image) : null;
        $oldBase = null;
        try {
            $result = DB::transaction(function () use ($event, $data, $newBase, $removeImage, $version, $admin, &$oldBase) {
                $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
                // оптимистическая блокировка
                if ($event->version !== $version) {
                    throw StaleEventException::make();
                }
                $old = $this->snapshot($event);
                $oldCapacity = $event->capacity;

                $this->guardLocked($event, $data);
                $event->fill($data);

                if ($newBase !== null) {
                    $oldBase = $event->image;
                    $event->image = $newBase;
                } elseif ($removeImage && $event->image) {
                    $oldBase = $event->image;
                    $event->image = null;
                }
                $event->version = $event->version + 1;

                $timeOrPlaceChanged = $event->isDirty(['starts_at', 'ends_at', 'address']);
                $capacityGrew = $event->capacity > $oldCapacity;
                $event->save();

                if ($timeOrPlaceChanged) {
                    $this->notifier->send($this->confirmedParticipants($event), 'event_changed',
                        ['event' => $event->title], route('events.show', $event));
                }
                if ($capacityGrew && $event->status === EventStatus::RegistrationOpen) {
                    $this->registrations->processWaitlist($event);
                }
                $this->audit->log('event.updated', $event, $this->diff($old, $this->snapshot($event), true), $this->diff($old, $this->snapshot($event), false), $admin);

                return $event;
            }, 3);
        } catch (\Throwable $e) {
            $this->images->delete($newBase);
            throw $e;
        }
        $this->images->delete($oldBase);

        return $result;
    }

    public function delete(Event $event, User $admin): void
    {
        $base = DB::transaction(function () use ($event, $admin) {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($event->status !== EventStatus::Draft) {
                throw BusinessRuleException::message('event_delete_only_draft');
            }
            $this->audit->log('event.deleted', $event, $this->snapshot($event), null, $admin);
            $event->delete();

            return $event->image;
        });
        $this->images->delete($base);
    }

    // ----------------------------------------------------------------

    /** @param array<string,mixed> $data */
    private function guardLocked(Event $event, array $data): void
    {
        if (in_array($event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
            $occupied = $this->registrations->occupiedSeats($event);
            if ((int) $data['capacity'] < $occupied) {
                throw BusinessRuleException::message('capacity_below_occupied', ['occupied' => $occupied]);
            }
        }
        if (in_array($event->status, [EventStatus::RegistrationClosed, EventStatus::Completed, EventStatus::Cancelled], true)) {
            $changed = ! $event->starts_at->equalTo($data['starts_at'])
                || ! $event->ends_at->equalTo($data['ends_at'])
                || $event->capacity !== (int) $data['capacity'];
            if ($changed) {
                throw BusinessRuleException::message('event_locked_registration_closed');
            }
        }
    }

    /** Участники команд с подтверждённой регистрацией (по снимку состава). */
    private function confirmedParticipants(Event $event)
    {
        return User::query()->whereIn('id',
            RegistrationMember::query()->select('user_id')->whereIn('registration_id',
                EventRegistration::query()->select('id')->where('event_id', $event->id)->where('status', 'confirmed')))->get();
    }

    /** @return array<string,mixed> */
    private function snapshot(Event $event): array
    {
        $out = [];
        foreach (self::FIELDS as $f) {
            $v = $event->getAttribute($f);
            $out[$f] = $v instanceof CarbonInterface ? $v->utc()->format('Y-m-d H:i:s') : $v;
        }
        $out['image'] = $event->image;

        return $out;
    }

    /** @param array<string,mixed> $a @param array<string,mixed> $b @return array<string,mixed> */
    private function diff(array $a, array $b, bool $old): array
    {
        $out = [];
        foreach ($b as $k => $v) {
            if (($a[$k] ?? null) != $v) {
                $out[$k] = $old ? ($a[$k] ?? null) : $v;
            }
        }

        return $out;
    }
}
