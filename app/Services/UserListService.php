<?php

namespace App\Services;

use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Выборка пользователей для /users и /users/export.csv (одна и та же логика фильтров и сортировки). */
class UserListService
{
    /** @param array<string,mixed> $f */
    public function query(array $f): Builder
    {
        $q = User::query()->with('activeMembership');

        if (($term = trim((string) ($f['q'] ?? ''))) !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $digits = preg_replace('/\D+/', '', $term);
            if ($digits !== '' && $digits[0] === '8') {
                $digits = '7'.substr($digits, 1); // 8701… == +7701…
            }
            $q->where(function (Builder $w) use ($like, $digits) {
                $w->where('name', 'like', $like)->orWhere('email', 'like', $like);
                if ($digits !== '') {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
            });
        }

        $inTeam = TeamMember::query()->whereNull('left_at')->select('user_id');
        match ($f['team'] ?? null) {
            'yes' => $q->whereIn('id', $inTeam),
            'no' => $q->whereNotIn('id', $inTeam),
            default => null,
        };
        match ($f['status'] ?? null) {
            'active' => $q->where('is_blocked', false),
            'blocked' => $q->where('is_blocked', true),
            default => null,
        };

        match ($f['sort'] ?? 'date_desc') {
            'name_asc' => $q->orderBy('name')->orderBy('id'),
            'name_desc' => $q->orderByDesc('name')->orderBy('id'),
            'date_asc' => $q->orderBy('created_at')->orderBy('id'),
            default => $q->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $q;
    }
}
