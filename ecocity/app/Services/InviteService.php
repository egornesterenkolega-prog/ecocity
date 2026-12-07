<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidInviteException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Ссылки-приглашения (раздел 6.6). В БД хранится только SHA-256 токена. */
class InviteService
{
    public function __construct(
        private readonly TeamMembershipService $membership,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{invite:TeamInvite,url:string} */
    public function create(Team $team, User $captain): array
    {
        return DB::transaction(function () use ($team, $captain) {
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
            if ($team->isDisbanded() || ! $captain->isCaptainOf($team)) {
                throw BusinessRuleException::message('not_captain');
            }
            $token = Str::random(48);
            $invite = new TeamInvite;
            $invite->team_id = $team->id;
            $invite->created_by = $captain->id;
            $invite->token_hash = TeamInvite::hashToken($token);
            $invite->expires_at = now()->addHours((int) config('ecocity.invite_ttl_hours'));
            $invite->max_uses = (int) config('ecocity.invite_max_uses');
            $invite->uses_count = 0;
            $invite->created_at = now();
            $invite->save();

            // токен в журнал не пишем
            $this->audit->log('team.invite_created', $invite, null, ['team_id' => $team->id, 'max_uses' => $invite->max_uses], $captain);

            return ['invite' => $invite, 'url' => route('invite.show', $token)];
        });
    }

    public function revoke(TeamInvite $invite, User $captain): void
    {
        DB::transaction(function () use ($invite, $captain) {
            $inv = TeamInvite::query()->whereKey($invite->id)->lockForUpdate()->firstOrFail();
            if ($inv->revoked_at === null) {
                $inv->revoked_at = now();
                $inv->save();
                $this->audit->log('team.invite_revoked', $inv, null, ['team_id' => $inv->team_id], $captain);
            }
        });
    }

    /** Недействительный токен — всегда одно и то же сообщение и 404. */
    public function resolve(string $token): TeamInvite
    {
        $invite = TeamInvite::query()->with('team')->where('token_hash', TeamInvite::hashToken($token))->first();
        if (! $invite || ! $invite->isUsable() || $invite->team->isDisbanded()) {
            throw InvalidInviteException::make();
        }

        return $invite;
    }

    public function accept(string $token, User $user): Team
    {
        return DB::transaction(function () use ($token, $user) {
            $invite = $this->resolve($token);

            // атомарный инкремент: при одновременном переходе лимит не будет превышен
            $affected = DB::table('team_invites')
                ->where('id', $invite->id)
                ->whereNull('revoked_at')
                ->whereColumn('uses_count', '<', 'max_uses')
                ->where('expires_at', '>', now())
                ->update(['uses_count' => DB::raw('uses_count + 1')]);
            if ($affected !== 1) {
                throw InvalidInviteException::make();
            }

            // если правила членства запретят вступление — транзакция откатится, счётчик не расходуется
            $this->membership->addMember($invite->team, $user);
            $this->audit->log('team.invite_used', $invite, null, ['user_id' => $user->id, 'team_id' => $invite->team_id], $user);

            return $invite->team;
        }, 3);
    }
}
