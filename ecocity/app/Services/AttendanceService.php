<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Отметка присутствия (раздел 8.6). */
class AttendanceService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly StatsService $stats,
    ) {}

    /** Можно ли ещё менять отметки: 7 дней (config) после окончания мероприятия. */
    public function isEditable(Event $event): bool
    {
        return $event->status === EventStatus::Completed
            && now()->lte($event->ends_at->copy()->addDays((int) config('ecocity.attendance_edit_days')));
    }

    /** @param list<int> $attendedIds id строк registration_members, отмеченных «присутствовал»; остальные — «отсутствовал» */
    public function save(Event $event, array $attendedIds, User $admin): void
    {
        DB::transaction(function () use ($event, $attendedIds, $admin) {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($event->status !== EventStatus::Completed) {
                throw BusinessRuleException::message('attendance_not_available');
            }
            if (! $this->isEditable($event)) {
                throw BusinessRuleException::message('attendance_edit_expired', ['days' => config('ecocity.attendance_edit_days')]);
            }
            $ids = RegistrationMember::query()
                ->whereIn('registration_id', fn ($q) => $q->select('id')->from('event_registrations')
                    ->where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed->value))
                ->pluck('id')->all();
            $present = array_values(array_intersect($ids, $attendedIds));
            $absent = array_values(array_diff($ids, $present));

            if ($present) {
                RegistrationMember::query()->whereIn('id', $present)->update(['attended' => true]);
            }
            if ($absent) {
                RegistrationMember::query()->whereIn('id', $absent)->update(['attended' => false]);
            }
            $this->audit->log('event.attendance_saved', $event, null, ['present' => count($present), 'absent' => count($absent)], $admin);
            $this->stats->forget();
        });
    }
}
