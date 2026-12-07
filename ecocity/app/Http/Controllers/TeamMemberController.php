<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferCaptainRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\Request;

class TeamMemberController extends Controller
{
    public function leave(Request $request, Team $team, TeamMembershipService $service)
    {
        $this->authorize('leave', $team);
        $service->leave($request->user());

        return redirect()->route('teams.index')->with('success', __('teams.left'));
    }

    public function destroy(Request $request, Team $team, User $user, TeamMembershipService $service)
    {
        $this->authorize('manage', $team);
        $service->kick($team, $user, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('teams.kicked'));
    }

    public function transferCaptaincy(TransferCaptainRequest $request, Team $team, TeamMembershipService $service)
    {
        $this->authorize('manage', $team);
        $new = User::query()->findOrFail($request->validated('new_captain_id'));
        $service->transferCaptaincy($team, $new, $request->user(), $request->validated('password'));

        return redirect()->route('teams.show', $team)->with('success', __('teams.captain_transferred'));
    }
}
