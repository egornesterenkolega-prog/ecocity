<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /** role, is_blocked и т.п. НИКОГДА не массово присваиваются. */
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'must_change_password' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Текущее (активное) членство. */
    public function activeMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at')->with('team');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    /** Текущая команда или null. Используется в шапке/политиках; кешируется на время запроса. */
    public function currentTeam(): ?Team
    {
        if (! $this->relationLoaded('activeMembership')) {
            $this->load('activeMembership');
        }

        return $this->activeMembership?->team;
    }

    public function isCaptainOf(Team $team): bool
    {
        $m = $this->activeMembership ?? $this->load('activeMembership')->activeMembership;

        return $m !== null && $m->team_id === $team->id && $m->is_captain;
    }

    protected function phoneFormatted(): Attribute
    {
        return Attribute::get(fn () => Phone::format($this->phone));
    }
}
