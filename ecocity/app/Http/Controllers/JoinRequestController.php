<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectJoinRequestRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamJoinRequestService;
use Illuminate\Http\Request;

class JoinRequestController extends Controller
{
    public function store(Request $request, Team $team, TeamJoinRequestService $service)
    {
        $this->authorize('apply', $team);
        $service->apply($request->user(), $team);

        return redirect()->route('teams.show', $team)->with('success', __('teams.request_sent'));
    }

    public function destroy(Request $request, TeamJoinRequest $joinRequest, TeamJoinRequestService $service)
    {
        $this->authorize('revoke', $joinRequest);
        $service->revoke($joinRequest, $request->user());

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('teams.request_revoked'));
    }

    public function approve(RejectJoinRequestRequest $request, TeamJoinRequest $joinRequest, TeamJoinRequestService $service)
    {
        $this->authorize('decide', $joinRequest);
        $service->approve($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('teams.request_approved'));
    }

    public function reject(RejectJoinRequestRequest $request, TeamJoinRequest $joinRequest, TeamJoinRequestService $service)
    {
        $this->authorize('decide', $joinRequest);
        $service->reject($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('teams.request_rejected'));
    }
}
