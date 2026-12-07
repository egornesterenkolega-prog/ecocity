<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Http\Requests\VolunteerRequest;
use App\Models\Direction;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VolunteerController extends Controller
{
    public function show(): View
    {
        return view('volunteer.show', [
            'directions' => Direction::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
            'formats' => ParticipationFormat::cases(),
            'slots' => TimeSlot::cases(),
        ]);
    }

    public function store(VolunteerRequest $request, VolunteerApplicationService $service): RedirectResponse
    {
        if ($request->honeypotTripped()) {
            return redirect()->route('volunteer.thanks')
                ->with('volunteer_application_id', (int) VolunteerApplication::query()->max('id') + 1);
        }
        $application = $service->submit($request->applicationData(), $request->ip());

        return redirect()->route('volunteer.thanks')->with('volunteer_application_id', $application->id);
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        $id = $request->session()->get('volunteer_application_id');
        if ($id === null) {
            return redirect()->route('volunteer.show');
        }

        return view('volunteer.thanks', ['applicationId' => $id]);
    }
}
