<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\ChangeStatusRequest;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;

class EventStatusController extends Controller
{
    public function update(ChangeStatusRequest $request, Event $event, EventStatusService $statuses): RedirectResponse
    {
        $this->authorize('changeStatus', $event);
        $to = EventStatus::from($request->validated('to'));
        $statuses->transition($event, $to, $request->user(), $request->validated('comment'));

        return redirect()->route('events.show', $event)->with('success', __('events.status_changed', ['status' => $to->label()]));
    }
}
