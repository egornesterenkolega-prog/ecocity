<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelRegistrationRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    public function __construct(private readonly EventRegistrationService $registrations) {}

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('register', $event);
        $user = $request->user();
        $this->registrations->register($user->currentTeam(), $event, $user);

        return redirect()->route('events.show', $event)->with('success', __('events.registered'));
    }

    public function waitlist(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('register', $event);
        $user = $request->user();
        $this->registrations->joinWaitlist($user->currentTeam(), $event, $user);

        return redirect()->route('events.show', $event)->with('success', __('events.waitlisted'));
    }

    public function destroy(CancelRegistrationRequest $request, EventRegistration $registration): RedirectResponse
    {
        $this->authorize('cancel', $registration);
        $this->registrations->cancel($registration, $request->user(), $request->validated('reason'));

        return redirect()->route('events.show', $registration->event_id)->with('success', __('events.registration_cancelled'));
    }
}
