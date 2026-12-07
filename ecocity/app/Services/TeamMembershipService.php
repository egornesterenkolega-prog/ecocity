<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\LeaveReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Членство в командах (раздел 6.5). Все изменения состава проходят проверки раздела 8.4
 * (через EventRegistrationService) в одной транзакции.
 */
class TeamMembershipService
{
    public function __construct(
        private readonly EventRegistrationService $registrations,
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
    ) {}

    public function createTeam(User $user, string $name, ?string $description): Team
    {
        try {
            return DB::transaction(function () use ($user, $name, $description) {
                User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $this->assertCanJoinAnyTeam($user);

                $team = new Team(['name' => Text::collapse($name), 'description' => $description]);
                $team->save();
                $this->insertMember($team, $user, captain: true);
                $this->audit->log('team.created', $team, null, ['name' => $team->name], $user);

                return $team;
            });
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleException::message('team_name_taken');
        }
    }

    /** Добавление участника (одобрение заявки, вступление по приглашению). */
    public function addMember(Team $team, User $user): void
    {
        try {
            DB::transaction(function () use ($team, $user) {
                $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
                $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($team->isDisbanded()) {
                    throw BusinessRuleException::message('team_not_found');
                }
                if ($user->is_blocked) {
                    throw BusinessRuleException::message('user_blocked');
                }
                $this->assertCanJoinAnyTeam($user);
                $max = (int) config('ecocity.max_team_size');
                if ($team->activeMembers()->count() >= $max) {
                    throw BusinessRuleException::message('team_full', ['team' => $team->name, 'max' => $max]);
                }
                $this->registrations->assertMembershipChangeAllowed($team, +1);

                $this->insertMember($team, $user, captain: false);
                $this->cancelPendingRequestsOf($user);
                $this->registrations->applyMembershipChange($team);
                $this->audit->log('team.member_joined', $team, null, ['user_id' => $user->id]);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleException::message('already_in_team', ['team' => '—']);
        }
    }

    /** Выход / исключение / блокировка участника. */
    public function removeMember(Team $team, User $user, LeaveReason $reason, ?User $actor = null): void
    {
        DB::transaction(function () use ($team, $user, $reason, $actor) {
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
            $membership = TeamMember::query()
                ->where('team_id', $team->id)->where('user_id', $user->id)->whereNull('left_at')
                ->lockForUpdate()->first();
            if (! $membership) {
                throw BusinessRuleException::message('not_a_member');
            }
            $count = $team->activeMembers()->count();

            if ($membership->is_captain) {
                if ($count > 1) {
                    throw BusinessRuleException::message('captain_cannot_leave');
                }
                $this->disband($team, $membership, $reason);

                return;
            }

            $this->registrations->assertMembershipChangeAllowed($team, -1);
            $this->closeMembership($membership, $reason);
            $this->registrations->applyMembershipChange($team);
            $this->audit->log('team.member_removed', $team, ['user_id' => $user->id], ['reason' => $reason->value], $actor);

            if (in_array($reason, [LeaveReason::KickedByCaptain, LeaveReason::KickedByAdmin], true)) {
                $this->notifier->send($user, 'member_kicked', ['team' => $team->name]);
            }
        }, 3);
    }

    public function leave(User $user): void
    {
        $membership = TeamMember::query()->where('user_id', $user->id)->whereNull('left_at')->first();
        if (! $membership) {
            throw BusinessRuleException::message('not_a_member');
        }
        $this->removeMember($membership->team, $user, LeaveReason::Left, $user);
    }

    public function kick(Team $team, User $target, User $actor): void
    {
        if ($actor->id === $target->id) {
            throw BusinessRuleException::message('captain_cannot_leave');
        }
        $reason = $actor->isAdmin() ? LeaveReason::KickedByAdmin : LeaveReason::KickedByCaptain;
        $this->removeMember($team, $target, $reason, $actor);
    }

    /** Передача капитанства (подтверждается паролем текущего капитана). */
    public function transferCaptaincy(Team $team, User $newCaptain, User $actor, string $password): void
    {
        DB::transaction(function () use ($team, $newCaptain, $actor, $password) {
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
            if (! Hash::check($password, $actor->password)) {
                throw BusinessRuleException::message('wrong_password');
            }
            $old = TeamMember::query()->where('team_id', $team->id)->where('user_id', $actor->id)
                ->whereNull('left_at')->where('is_captain', true)->lockForUpdate()->first();
            if (! $old) {
                throw BusinessRuleException::message('not_captain');
            }
            $new = TeamMember::query()->where('team_id', $team->id)->where('user_id', $newCaptain->id)
                ->whereNull('left_at')->lockForUpdate()->first();
            if (! $new || $new->id === $old->id) {
                throw BusinessRuleException::message('captain_transfer_invalid');
            }
            // сначала снимаем права: уникальный индекс «один капитан в команде»
            $old->is_captain = false;
            $old->save();
            $new->is_captain = true;
            $new->save();

            $this->audit->log('team.captain_transferred', $team, ['captain_id' => $actor->id], ['captain_id' => $newCaptain->id]);
            $this->notifier->send($this->notifier->teamUsers($team), 'captain_transferred',
                ['team' => $team->name, 'user' => $newCaptain->name], route('teams.show', $team));
        });
    }

    // ---------------------------------------------------------------- внутреннее

    /** Пользователь может вступить/создать команду: не админ и не состоит в команде. */
    public function assertCanJoinAnyTeam(User $user): void
    {
        if ($user->isAdmin()) {
            throw BusinessRuleException::message('admin_no_teams');
        }
        $current = TeamMember::query()->where('user_id', $user->id)->whereNull('left_at')->with('team')->first();
        if ($current) {
            throw BusinessRuleException::message('already_in_team', ['team' => $current->team->name]);
        }
    }

    private function insertMember(Team $team, User $user, bool $captain): void
    {
        $m = new TeamMember;
        $m->team_id = $team->id;
        $m->user_id = $user->id;
        $m->is_captain = $captain;
        $m->joined_at = now();
        $m->save();
    }

    private function closeMembership(TeamMember $m, LeaveReason $reason): void
    {
        $m->left_at = now();
        $m->leave_reason = $reason;
        $m->save();
    }

    private function disband(Team $team, TeamMember $last, LeaveReason $reason): void
    {
        $this->registrations->assertDisbandAllowed($team);
        $this->closeMembership($last, $reason);
        $team->forceFill(['disbanded_at' => now()])->save();
        $this->registrations->cancelRegistrationsOfDisbandedTeam($team);

        // заявки на рассмотрении аннулируются, приглашения отзываются
        $pending = TeamJoinRequest::query()->where('team_id', $team->id)
            ->where('status', JoinRequestStatus::Pending->value)->with('user')->get();
        foreach ($pending as $req) {
            $req->status = JoinRequestStatus::Cancelled;
            $req->decided_at = now();
            $req->save();
            $this->notifier->send($req->user, 'join_request_cancelled', ['team' => $team->name]);
        }
        TeamInvite::query()->where('team_id', $team->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $this->audit->log('team.disbanded', $team, null, ['reason' => $last->leave_reason?->value]);
    }

    /** При вступлении в любую команду все остальные заявки пользователя «На рассмотрении» -> «Аннулирована». */
    private function cancelPendingRequestsOf(User $user): void
    {
        $pending = TeamJoinRequest::query()->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending->value)->with('team')->get();
        foreach ($pending as $req) {
            $req->status = JoinRequestStatus::Cancelled;
            $req->decided_at = now();
            $req->save();
            $this->notifier->send($user, 'join_request_cancelled', ['team' => $req->team->name]);
        }
    }
}
