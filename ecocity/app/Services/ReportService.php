<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\RegistrationMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Отчёты: только агрегирующие SQL-запросы (GROUP BY), без перебора записей в PHP. */
class ReportService
{
    /**
     * Сводка по направлениям (все направления, даже с нулями).
     *
     * @return Collection<int,object>
     */
    public function directionSummary(Carbon $from, Carbon $to): Collection
    {
        $confirmed = RegistrationStatus::Confirmed->value;

        // 1) мероприятия по статусам
        $byStatus = DB::table('events')->whereBetween('starts_at', [$from, $to])
            ->groupBy('direction_id', 'status')
            ->select('direction_id', 'status', DB::raw('COUNT(*) AS c'))->get()
            ->groupBy('direction_id');

        // 2) уникальные команды и участники подтверждённых регистраций
        $people = DB::table('event_registrations AS r')
            ->join('events AS e', 'e.id', '=', 'r.event_id')
            ->leftJoin('registration_members AS m', 'm.registration_id', '=', 'r.id')
            ->where('r.status', $confirmed)->whereBetween('e.starts_at', [$from, $to])
            ->groupBy('e.direction_id')
            ->select('e.direction_id', DB::raw('COUNT(DISTINCT r.team_id) AS teams'), DB::raw('COUNT(DISTINCT m.user_id) AS participants'))
            ->get()->keyBy('direction_id');

        // 3) средняя заполняемость (занятые / лимит), по мероприятиям кроме черновиков и отменённых
        $occupied = DB::table('event_registrations')->where('status', $confirmed)
            ->groupBy('event_id')->select('event_id', DB::raw('SUM(members_count) AS occ'));
        $fill = DB::table('events AS e')
            ->leftJoinSub($occupied, 's', 's.event_id', '=', 'e.id')
            ->whereBetween('e.starts_at', [$from, $to])
            ->whereNotIn('e.status', [EventStatus::Draft->value, EventStatus::Cancelled->value])
            ->groupBy('e.direction_id')
            ->select('e.direction_id', DB::raw('AVG(COALESCE(s.occ, 0) / e.capacity * 100) AS fill'))
            ->get()->keyBy('direction_id');

        // 4) посещаемость на завершённых мероприятиях (только отмеченные)
        $att = DB::table('registration_members AS m')
            ->join('event_registrations AS r', 'r.id', '=', 'm.registration_id')
            ->join('events AS e', 'e.id', '=', 'r.event_id')
            ->where('r.status', $confirmed)->where('e.status', EventStatus::Completed->value)
            ->whereNotNull('m.attended')->whereBetween('e.starts_at', [$from, $to])
            ->groupBy('e.direction_id')
            ->select('e.direction_id', DB::raw('SUM(m.attended) AS present'), DB::raw('COUNT(*) AS marked'))
            ->get()->keyBy('direction_id');

        return Direction::query()->orderBy('sort_order')->orderBy('name')->get()->map(function ($d) use ($byStatus, $people, $fill, $att) {
            $counts = ($byStatus[$d->id] ?? collect())->pluck('c', 'status');
            $a = $att[$d->id] ?? null;

            return (object) [
                'direction' => $d,
                'status_counts' => collect(EventStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($counts[$s->value] ?? 0)]),
                'total' => (int) $counts->sum(),
                'teams' => (int) ($people[$d->id]->teams ?? 0),
                'participants' => (int) ($people[$d->id]->participants ?? 0),
                'fill' => isset($fill[$d->id]) ? round((float) $fill[$d->id]->fill, 1) : null,
                'attendance' => $a && $a->marked > 0 ? round($a->present / $a->marked * 100, 1) : null,
            ];
        });
    }

    /** Топ-10 волонтёров по числу посещённых мероприятий. @return Collection<int,object> */
    public function topVolunteers(Carbon $from, Carbon $to): Collection
    {
        return DB::table('registration_members AS m')
            ->join('users AS u', 'u.id', '=', 'm.user_id')
            ->join('event_registrations AS r', 'r.id', '=', 'm.registration_id')
            ->join('events AS e', 'e.id', '=', 'r.event_id')
            ->where('m.attended', 1)->where('r.status', RegistrationStatus::Confirmed->value)
            ->whereBetween('e.starts_at', [$from, $to])
            ->groupBy('u.id', 'u.name')
            ->select('u.id', 'u.name', DB::raw('COUNT(DISTINCT e.id) AS visited'))
            ->orderByDesc('visited')->orderBy('u.name')->limit(10)->get();
    }

    /** Последние мероприятия периода для ссылок на отчёты (не более $limit). */
    public function events(Carbon $from, Carbon $to, int $limit = 50): Collection
    {
        return Event::query()->with('direction:id,name')->withSeats()
            ->whereBetween('starts_at', [$from, $to])->orderByDesc('starts_at')->limit($limit)->get();
    }

    public function eventsCount(Carbon $from, Carbon $to): int
    {
        return Event::query()->whereBetween('starts_at', [$from, $to])->count();
    }

    /** Итоги по мероприятию одним запросом. @return array<string,int|float|null> */
    public function eventTotals(Event $event): array
    {
        $row = DB::table('event_registrations AS r')
            ->leftJoin('registration_members AS m', 'm.registration_id', '=', 'r.id')
            ->where('r.event_id', $event->id)->where('r.status', RegistrationStatus::Confirmed->value)
            ->select(
                DB::raw('COUNT(DISTINCT r.id) AS teams'),
                DB::raw('COUNT(m.id) AS participants'),
                DB::raw('COALESCE(SUM(m.attended = 1), 0) AS present'),
                DB::raw('COALESCE(SUM(m.attended = 0), 0) AS absent'),
                DB::raw('COALESCE(SUM(m.attended IS NULL AND m.id IS NOT NULL), 0) AS unmarked'),
            )->first();

        $marked = (int) $row->present + (int) $row->absent;

        return [
            'teams' => (int) $row->teams,
            'participants' => (int) $row->participants,
            'present' => (int) $row->present,
            'absent' => (int) $row->absent,
            'unmarked' => (int) $row->unmarked,
            'attendance' => $marked > 0 ? round($row->present / $marked * 100, 1) : null,
            'occupied' => (int) $row->participants,
        ];
    }

    /** Подтверждённые регистрации со снимком состава (eager loading). */
    public function eventRegistrations(Event $event): Collection
    {
        return $event->confirmedRegistrations()->with(['team:id,name', 'members.user:id,name,email,phone'])->orderBy('id')->get();
    }

    /** Построчный поток для CSV. */
    public function eventCsvRows(Event $event): \Generator
    {
        $q = RegistrationMember::query()
            ->join('event_registrations AS r', 'r.id', '=', 'registration_members.registration_id')
            ->join('teams AS t', 't.id', '=', 'r.team_id')
            ->join('users AS u', 'u.id', '=', 'registration_members.user_id')
            ->where('r.event_id', $event->id)->where('r.status', RegistrationStatus::Confirmed->value)
            ->orderBy('t.name')->orderBy('u.name')
            ->select('t.name AS team', 'u.name', 'u.email', 'u.phone', 'registration_members.attended');

        foreach ($q->lazy(500) as $r) {
            yield [$r->team, $r->name, $r->email, $r->phone, match (true) {
                $r->attended === null => 'Не отмечено',
                (bool) $r->attended => 'Присутствовал',
                default => 'Отсутствовал',
            }];
        }
    }
}
