<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['disbanded_at' => 'datetime'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('teams.disbanded_at');
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Текущие участники (с пользователями). */
    public function activeMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class)->whereNull('left_at');
    }

    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at')->where('is_captain', true);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(TeamInvite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /** Подтверждённые регистрации — для ->withCount('confirmedRegistrations'). */
    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', 'confirmed');
    }

    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->whereIn('status', ['confirmed', 'waitlist']);
    }
}
