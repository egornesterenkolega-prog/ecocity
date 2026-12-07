<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Support\Dt;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Заявки на вступление в команду (раздел 6.4). */
class TeamJoinRequestService
{
    public function __construct(
        private readonly TeamMembershipService $membership,
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
    ) {}

    /** Момент, до которого повторная заявка в команду недоступна (после отклонения), или null. */
    public function cooldownUntil(User $user, Team $team): ?Carbon
    {
        $last = TeamJoinRequest::query()
            ->where('team_id', $team->id)->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Rejected->value)
            ->orderByDesc('decided_at')->first();
        if (! $last || ! $last->decided_at) {
            return null;
        }
        $until = $last->decided_at->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));

        return $until->isFuture() ? $until : null;
    }

    public function apply(User $user, Team $team): TeamJoinRequest
    {
        try {
            return DB::transaction(function () use ($user, $team) {
                $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
                if ($team->isDisbanded()) {
                    throw BusinessRuleException::message('team_not_found');
                }
                $this->membership->assertCanJoinAnyTeam($user);
                $max = (int) config('ecocity.max_team_size');
                if ($team->activeMembers()->count() >= $max) {
                    throw BusinessRuleException::message('team_full', ['team' => $team->name, 'max' => $max]);
                }
                $pending = TeamJoinRequest::query()->where('team_id', $team->id)->where('user_id', $user->id)
                    ->where('status', JoinRequestStatus::Pending->value)->exists();
                if ($pending) {
                    throw BusinessRuleException::message('join_request_pending');
                }
                if ($until = $this->cooldownUntil($user, $team)) {
                    throw BusinessRuleException::message('reapply_cooldown', ['team' => $team->name, 'datetime' => Dt::format($until)]);
                }

                $req = new TeamJoinRequest;
                $req->team_id = $team->id;
                $req->user_id = $user->id;
                $req->status = JoinRequestStatus::Pending;
                $req->save();

                $captain = User::query()->whereIn('id', $team->captainMembership()->select('user_id'))->get();
                $this->notifier->send($captain, 'join_request_new', ['team' => $team->name, 'user' => $user->name], route('teams.show', $team));
                $this->audit->log('team.join_requested', $req, null, ['team_id' => $team->id], $user);

                return $req;
            });
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleException::message('join_request_pending');
        }
    }

    public function revoke(TeamJoinRequest $request, User $actor): void
    {
        DB::transaction(function () use ($request, $actor) {
            $req = TeamJoinRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($req->user_id !== $actor->id || $req->status !== JoinRequestStatus::Pending) {
                throw BusinessRuleException::message('join_request_not_pending');
            }
            $req->status = JoinRequestStatus::Revoked;
            $req->decided_at = now();
            $req->save();
            $this->audit->log('team.join_request_revoked', $req, ['status' => 'pending'], ['status' => 'revoked'], $actor);
        });
    }

    /**
     * Одобрение — одна транзакция: любая BusinessRuleException из addMember откатывает всё,
     * заявка остаётся «На рассмотрении». Одобрение не даёт прав капитана.
     */
    public function approve(TeamJoinRequest $request, User $captain, ?string $comment = null): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $req = $this->lockPending($request, $captain);
            $req->status = JoinRequestStatus::Approved;
            $req->decided_by = $captain->id;
            $req->decided_at = now();
            $req->comment = $this->clean($comment);
            $req->save();

            $this->membership->addMember($req->team, $req->user);

            $this->notifier->send($req->user, 'join_request_approved', ['team' => $req->team->name], route('teams.show', $req->team));
            $this->audit->log('team.join_request_approved', $req, ['status' => 'pending'], ['status' => 'approved'], $captain);
        }, 3);
    }

    public function reject(TeamJoinRequest $request, User $captain, ?string $comment = null): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $req = $this->lockPending($request, $captain);
            $req->status = JoinRequestStatus::Rejected;
            $req->decided_by = $captain->id;
            $req->decided_at = now();
            $req->comment = $this->clean($comment);
            $req->save();

            $this->notifier->send($req->user, 'join_request_rejected', ['team' => $req->team->name], route('teams.show', $req->team));
            $this->audit->log('team.join_request_rejected', $req, ['status' => 'pending'], ['status' => 'rejected'], $captain);
        });
    }

    private function lockPending(TeamJoinRequest $request, User $captain): TeamJoinRequest
    {
        $req = TeamJoinRequest::query()->whereKey($request->id)->lockForUpdate()->with(['team', 'user'])->firstOrFail();
        if ($req->status !== JoinRequestStatus::Pending) {
            throw BusinessRuleException::message('join_request_not_pending');
        }
        if (! $captain->isCaptainOf($req->team)) {
            throw BusinessRuleException::message('not_captain');
        }

        return $req;
    }

    private function clean(?string $comment): ?string
    {
        $c = trim((string) $comment);

        return $c === '' ? null : mb_substr($c, 0, 500);
    }
}
