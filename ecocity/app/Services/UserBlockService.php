<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\LeaveReason;
use App\Exceptions\BusinessRuleException;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserBlockService
{
    public function __construct(
        private readonly TeamMembershipService $memberships,
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
    ) {}

    /** Блокировка: исключение из команды по тем же правилам, что и обычный выход; всё в одной транзакции. */
    public function block(User $user, string $reason, User $admin): void
    {
        $reason = trim($reason);
        DB::transaction(function () use ($user, $reason, $admin) {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->isAdmin()) {
                throw BusinessRuleException::message('block_admin');
            }
            if ($reason === '') {
                throw BusinessRuleException::message('block_reason_required');
            }
            if ($user->is_blocked) {
                return;
            }

            $membership = TeamMember::query()->where('user_id', $user->id)->whereNull('left_at')->with('team')->first();
            if ($membership) {
                $team = $membership->team;
                if ($membership->is_captain && $team->activeMembers()->count() > 1) {
                    throw BusinessRuleException::message('cannot_leave_blocked_captain');
                }
                // правила раздела 8.4 могут запретить — исключение откатит всю транзакцию
                $this->memberships->removeMember($team, $user, LeaveReason::Blocked, $admin);
            }

            $pending = TeamJoinRequest::query()->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending->value)->get();
            foreach ($pending as $req) {
                $req->status = JoinRequestStatus::Cancelled;
                $req->decided_at = now();
                $req->save();
            }

            $user->forceFill(['is_blocked' => true, 'blocked_reason' => $reason, 'blocked_at' => now()])->save();
            $this->audit->log('user.blocked', $user, ['is_blocked' => false], ['is_blocked' => true, 'reason' => $reason], $admin);
        }, 3);
    }

    public function unblock(User $user, User $admin): void
    {
        DB::transaction(function () use ($user, $admin) {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $user->is_blocked) {
                return;
            }
            $user->forceFill(['is_blocked' => false, 'blocked_reason' => null, 'blocked_at' => null])->save();
            $this->audit->log('user.unblocked', $user, ['is_blocked' => true], ['is_blocked' => false], $admin);
        });
    }
}
