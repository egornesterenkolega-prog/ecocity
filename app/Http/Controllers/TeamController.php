<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\TeamIndexRequest;
use App\Http\Requests\TeamRequest;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Services\TeamJoinRequestService;
use App\Services\TeamMembershipService;
use App\Services\TeamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    public function index(TeamIndexRequest $request)
    {
        $this->authorize('viewAny', Team::class);
        $user = $request->user();
        $f = $request->validated();
        $max = (int) config('ecocity.max_team_size');
        $dir = ($f['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        $teams = Team::query()
            ->with('captainMembership.user')
            ->withCount(['activeMembers as members_count', 'confirmedRegistrations as events_count'])
            ->when(! ($user->isAdmin() && $request->boolean('show_disbanded')), fn ($q) => $q->active())
            ->when(! empty($f['q']), fn ($q) => $q->where('name', 'like', '%'.addcslashes($f['q'], '%_\\').'%'))
            ->when($request->boolean('free'), fn ($q) => $q->whereRaw(
                '(select count(*) from team_members tm where tm.team_id = teams.id and tm.left_at is null) < ?', [$max]))
            ->when(($f['sort'] ?? 'name') === 'members',
                fn ($q) => $q->orderBy('members_count', $dir),
                fn ($q) => $q->orderBy('name', $dir))
            ->orderBy('teams.id')
            ->paginate(12)->withQueryString();

        return view('teams.index', ['teams' => $teams, 'max' => $max]);
    }

    public function create()
    {
        $this->authorize('create', Team::class);

        return view('teams.create');
    }

    public function store(TeamRequest $request, TeamMembershipService $service)
    {
        $this->authorize('create', Team::class);
        $team = $service->createTeam($request->user(), $request->validated('name'), $request->validated('description'));

        return redirect()->route('teams.show', $team)->with('success', __('teams.created'));
    }

    public function show(Request $request, Team $team, TeamJoinRequestService $requests)
    {
        $this->authorize('view', $team);
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $isCaptain = $user->isCaptainOf($team);
        $members = $team->activeMembers()->with('user')->orderBy('joined_at')->orderBy('id')->get();
        $isMember = $members->contains('user_id', $user->id);

        $regs = EventRegistration::query()->where('team_id', $team->id)->with('event')
            ->when(! $isAdmin, fn ($q) => $q->whereIn('status', RegistrationStatus::activeValues()))
            ->orderByDesc('created_at')->get();

        $data = [
            'team' => $team, 'members' => $members, 'captain' => $members->firstWhere('is_captain', true),
            'isAdmin' => $isAdmin, 'isCaptain' => $isCaptain, 'isMember' => $isMember,
            'registrations' => $regs, 'max' => (int) config('ecocity.max_team_size'),
            'history' => $isAdmin ? $team->members()->with('user')->orderBy('joined_at')->orderBy('id')->get() : collect(),
            'pending' => $isCaptain ? TeamJoinRequest::query()->where('team_id', $team->id)
                ->where('status', JoinRequestStatus::Pending->value)->with('user')->orderBy('created_at')->get() : collect(),
            'invites' => $isCaptain ? TeamInvite::query()->where('team_id', $team->id)->orderByDesc('created_at')->get() : collect(),
            'inviteUrl' => $isCaptain ? session('invite_url') : null,
            'canApply' => Gate::allows('apply', $team),
            'myRequest' => null, 'cooldownUntil' => null,
        ];
        if (! $isAdmin && ! $isMember) {
            $data['myRequest'] = TeamJoinRequest::query()->where('team_id', $team->id)->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending->value)->first();
            $data['cooldownUntil'] = $requests->cooldownUntil($user, $team);
        }

        return view('teams.show', $data);
    }

    public function edit(Team $team)
    {
        $this->authorize('update', $team);

        return view('teams.edit', ['team' => $team]);
    }

    public function update(TeamRequest $request, Team $team, TeamService $service)
    {
        $this->authorize('update', $team);
        $service->update($team, $request->validated('name'), $request->validated('description'), $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('teams.updated'));
    }
}
