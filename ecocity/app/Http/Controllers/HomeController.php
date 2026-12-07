<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function index(StatsService $stats): View
    {
        $user = auth()->user();

        return view('pages.home', [
            'stats' => $stats->get(),
            'events' => $this->upcoming(),
            'cta' => $this->callToAction($user),
        ]);
    }

    /** Не более 3: сначала «Регистрация открыта» по возрастанию даты, затем «Регистрация закрыта» с датой в будущем. */
    private function upcoming(): Collection
    {
        $open = Event::query()->withSeats()->with('direction')
            ->where('status', EventStatus::RegistrationOpen->value)
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')->limit(3)->get();

        $left = 3 - $open->count();
        if ($left <= 0) {
            return $open;
        }
        $closed = Event::query()->withSeats()->with('direction')
            ->where('status', EventStatus::RegistrationClosed->value)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')->limit($left)->get();

        return $open->concat($closed)->values();
    }

    /** @return array{label:string,url:string} */
    private function callToAction($user): array
    {
        if (! $user) {
            return ['label' => 'Стать волонтёром', 'url' => route('volunteer.show')];
        }
        if ($user->isAdmin()) {
            return ['label' => 'Мероприятия', 'url' => route('events.index')];
        }
        $team = $user->currentTeam();
        if (! $team) {
            return ['label' => 'Найти команду', 'url' => route('teams.index')];
        }
        $next = Event::query()
            ->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
            ->where('ends_at', '>', now())
            ->whereHas('registrations', fn ($q) => $q->where('team_id', $team->id)
                ->whereIn('status', RegistrationStatus::activeValues()))
            ->orderBy('starts_at')->first();

        return $next
            ? ['label' => 'Ближайшее мероприятие: '.$next->title, 'url' => route('events.show', $next)]
            : ['label' => 'Выбрать мероприятие', 'url' => route('events.index')];
    }
}
