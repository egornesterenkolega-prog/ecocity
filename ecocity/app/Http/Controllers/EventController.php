<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\EventIndexRequest;
use App\Http\Requests\EventRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventService;
use App\Services\EventStatusService;
use App\Services\AttendanceService;
use App\Support\Dt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(
        private readonly EventService $events,
        private readonly EventStatusService $statuses,
        private readonly AttendanceService $attendance,
    ) {}

    public function index(EventIndexRequest $request): View
    {
        $user = $request->user();
        $now = now();
        $q = Event::query()->withSeats()->with('direction');

        if (! $user?->isAdmin()) {
            $q->published();
        }
        if ($request->filled('direction')) {
            $q->where('direction_id', (int) $request->input('direction'));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->input('status'));
        }
        if ($request->filled('from')) {
            $q->where('starts_at', '>=', Dt::parseInput($request->input('from').' 00:00'));
        }
        if ($request->filled('to')) {
            $q->where('starts_at', '<', Dt::parseInput($request->input('to').' 00:00')->addDay());
        }
        if ($request->filled('q')) {
            $like = '%'.addcslashes((string) $request->input('q'), '%_\\').'%';
            $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('address', 'like', $like));
        }
        // свободные места считаются подзапросом — без N+1
        $occupied = '(SELECT COALESCE(SUM(r.members_count),0) FROM event_registrations r WHERE r.event_id = events.id AND r.status = \'confirmed\')';
        if ($request->boolean('free')) {
            $q->whereRaw("events.capacity > $occupied");
        }
        if ($request->input('sort') === 'free') {
            $q->orderByRaw("(events.capacity - $occupied) ".($request->input('dir') === 'asc' ? 'asc' : 'desc'));
        } elseif ($request->input('dir') === 'desc') {
            $q->orderByDesc('starts_at');
        } elseif ($request->input('dir') === 'asc' && $request->input('sort') === 'date') {
            $q->orderBy('starts_at');
        } else {
            // по умолчанию: ближайшие предстоящие по возрастанию, затем прошедшие в обратном порядке
            $q->orderByRaw('(events.starts_at < ?) asc', [$now])
                ->orderByRaw('CASE WHEN events.starts_at >= ? THEN events.starts_at END asc', [$now])
                ->orderByRaw('CASE WHEN events.starts_at < ? THEN events.starts_at END desc', [$now]);
        }
        $paginator = $q->paginate(9)->withQueryString();

        $teamRegs = collect();
        $team = $user?->currentTeam();
        if ($team && $user->isCaptainOf($team)) {
            $teamRegs = EventRegistration::query()
                ->where('team_id', $team->id)
                ->whereIn('event_id', $paginator->pluck('id'))
                ->orderByDesc('id')->get()->unique('event_id')->keyBy('event_id');
        }

        $page = (int) $request->input('page', 1);

        return view('events.index', [
            'events' => $paginator,
            'teamRegs' => $teamRegs,
            'directions' => Direction::query()->orderBy('sort_order')->pluck('name', 'id')->all(),
            'statuses' => collect(EventStatus::cases())
                ->reject(fn ($s) => $s === EventStatus::Draft && ! $user?->isAdmin())
                ->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
            'canonical' => $page > 1 ? null : url('/events'),
        ]);
    }

    public function show(Event $event): View
    {
        $this->authorize('view', $event);
        $user = auth()->user();
        $event->loadMissing('direction');
        $event->loadCount('waitlistRegistrations as waitlist_count');
        $event->loadSum('confirmedRegistrations as occupied_seats', 'members_count');

        $confirmed = $event->confirmedRegistrations()->with('team')->orderBy('confirmed_at')->get();
        $team = $user?->currentTeam();
        $captain = $team && $user->isCaptainOf($team);

        $myReg = null;
        $waitPosition = null;
        $inSnapshot = null;
        if ($team) {
            $myReg = EventRegistration::query()->where('event_id', $event->id)->where('team_id', $team->id)
                ->whereIn('status', RegistrationStatus::activeValues())->first();
            if ($myReg?->status === RegistrationStatus::Waitlist) {
                $waitPosition = 1 + $event->waitlistRegistrations()
                    ->where(fn ($w) => $w->where('queued_at', '<', $myReg->queued_at)
                        ->orWhere(fn ($x) => $x->where('queued_at', $myReg->queued_at)->where('id', '<', $myReg->id)))
                    ->count();
            }
            if ($myReg && ! $captain) {
                $inSnapshot = $myReg->members()->where('user_id', $user->id)->exists();
            }
        }

        $data = [
            'event' => $event, 'confirmed' => $confirmed, 'myReg' => $myReg,
            'waitPosition' => $waitPosition, 'inSnapshot' => $inSnapshot,
            'isCaptain' => $captain, 'team' => $team,
            'teamSize' => $team ? $team->activeMembers()->count() : 0,
        ];

        if ($user?->isAdmin()) {
            $data['registrations'] = $event->registrations()
                ->with(['team', 'members.user'])->orderBy('created_at')->orderBy('id')->get();
            $data['history'] = $event->statusHistory()->with('author')->get();
            $data['transitions'] = $this->statuses->availableTransitions($event);
            $data['attendanceEditable'] = $this->attendance->isEditable($event);
        }

        return view('events.show', $data);
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('events.create', ['event' => new Event, 'directions' => $this->directions()]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $this->authorize('create', Event::class);
        $event = $this->events->create($request->payload(), $request->file('image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', __('events.created'));
    }

    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return view('events.edit', ['event' => $event, 'directions' => $this->directions()]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        $this->events->update($event, $request->payload(), $request->file('image'), $request->boolean('remove_image'), (int) $request->input('version'), $request->user());

        return redirect()->route('events.show', $event)->with('success', __('messages.saved'));
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->authorize('delete', $event);
        $this->events->delete($event, auth()->user());

        return redirect()->route('events.index')->with('success', __('messages.deleted'));
    }

    /** @return array<int,string> */
    private function directions(): array
    {
        return Direction::query()->orderBy('sort_order')->pluck('name', 'id')->all();
    }
}
