<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\User;
use App\Support\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class TeamService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function update(Team $team, string $name, ?string $description, User $actor): Team
    {
        try {
            return DB::transaction(function () use ($team, $name, $description, $actor) {
                $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
                $old = ['name' => $team->name, 'description' => $team->description];
                $team->fill(['name' => Text::collapse($name), 'description' => $description])->save();
                $this->audit->log('team.updated', $team, $old, ['name' => $team->name, 'description' => $team->description], $actor);

                return $team;
            });
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleException::message('team_name_taken');
        }
    }
}
