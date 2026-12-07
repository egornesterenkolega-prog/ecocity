<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Event;
use App\Services\ReportService;
use App\Support\CsvResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(ReportRequest $request): View
    {
        Gate::authorize('admin');
        $from = $request->fromUtc();
        $to = $request->toUtc();

        return view('reports.index', [
            'fromDate' => $request->fromDate(),
            'toDate' => $request->toDate(),
            'summary' => $this->reports->directionSummary($from, $to),
            'top' => $this->reports->topVolunteers($from, $to),
            'events' => $this->reports->events($from, $to),
            'eventsTotal' => $this->reports->eventsCount($from, $to),
        ]);
    }

    public function event(Event $event): View
    {
        Gate::authorize('admin');
        $event->load('direction');

        return view('reports.event', [
            'event' => $event,
            'totals' => $this->reports->eventTotals($event),
            'registrations' => $this->reports->eventRegistrations($event),
        ]);
    }

    public function eventCsv(Event $event): StreamedResponse
    {
        Gate::authorize('admin');

        return CsvResponse::stream('event-'.$event->id.'.csv', [
            'Команда', 'Участник', 'Электронная почта', 'Телефон', 'Присутствие',
        ], $this->reports->eventCsvRows($event));
    }
}
