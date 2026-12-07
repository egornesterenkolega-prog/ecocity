<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\InviteService;
use Illuminate\Http\Request;

class InviteController extends Controller
{
    public function show(Request $request, string $token, InviteService $service)
    {
        $invite = $service->resolve($token);
        if ($request->user() === null) {
            // после входа/регистрации пользователь вернётся на эту страницу
            $request->session()->put('url.intended', $request->fullUrl());
        }
        $team = $invite->team;
        $members = $team->activeMembers()->with('user')->get();

        return view('invites.show', [
            'team' => $team, 'captain' => $members->firstWhere('is_captain', true),
            'count' => $members->count(), 'token' => $token,
        ]);
    }

    public function store(Request $request, Team $team, InviteService $service)
    {
        $this->authorize('manage', $team);
        $result = $service->create($team, $request->user());

        return redirect()->route('teams.show', $team)->with('invite_url', $result['url'])->with('success', __('teams.invite_created'));
    }

    public function destroy(Request $request, TeamInvite $invite, InviteService $service)
    {
        $this->authorize('revoke', $invite);
        $service->revoke($invite, $request->user());

        return redirect()->route('teams.show', $invite->team_id)->with('success', __('teams.invite_revoked'));
    }

    public function join(Request $request, string $token, InviteService $service)
    {
        $this->authorize('joinViaInvite', Team::class);
        $team = $service->accept($token, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('teams.joined'));
    }
}
