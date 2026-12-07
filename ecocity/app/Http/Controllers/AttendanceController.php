<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Event;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;

class AttendanceController extends Controller
{
    public function update(AttendanceRequest $request, Event $event, AttendanceService $attendance): RedirectResponse
    {
        $this->authorize('markAttendance', $event);
        $attendance->save($event, $request->attendedIds(), $request->user());

        return redirect()->route('events.show', $event)->with('success', __('events.attendance_saved'));
    }
}
