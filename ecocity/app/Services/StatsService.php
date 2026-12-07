<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** Блок «EcoCity в цифрах» (главная, «О компании»). Кэшируется на stats_cache_minutes. */
class StatsService
{
    public const CACHE_KEY = 'ecocity.stats';

    /** @return array{users:int,teams:int,events:int,volunteers:int} */
    public function get(): array
    {
        $minutes = (int) config('ecocity.stats_cache_minutes');

        return Cache::remember(self::CACHE_KEY, now()->addMinutes(max(1, $minutes)), fn () => $this->compute());
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array{users:int,teams:int,events:int,volunteers:int} */
    private function compute(): array
    {
        return [
            'users' => User::query()->where('role', UserRole::User->value)->where('is_blocked', false)->count(),
            'teams' => Team::query()->active()->count(),
            'events' => Event::query()->where('status', EventStatus::Completed->value)->count(),
            'volunteers' => RegistrationMember::query()
                ->where('attended', true)
                ->whereHas('registration', fn ($q) => $q
                    ->where('status', RegistrationStatus::Confirmed->value)
                    ->whereHas('event', fn ($e) => $e->where('status', EventStatus::Completed->value)))
                ->count(),
        ];
    }
}
