<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class TeamInvite extends Model
{
    public $timestamps = false;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && $this->uses_count < $this->max_uses
            && $this->expires_at->isFuture();
    }

    /** Статус для списка: active / expired / revoked / exhausted. */
    public function statusKey(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'revoked',
            $this->uses_count >= $this->max_uses => 'exhausted',
            $this->expires_at->lte(Carbon::now()) => 'expired',
            default => 'active',
        };
    }
}
