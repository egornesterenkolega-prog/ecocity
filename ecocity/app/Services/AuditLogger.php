<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Единая точка записи в журнал аудита. Пароли и токены в журнал не попадают. */
class AuditLogger
{
    private const SECRET_KEYS = ['password', 'password_confirmation', 'current_password', 'token', 'token_hash', 'remember_token', '_token'];

    /**
     * @param  array<string,mixed>|null  $old
     * @param  array<string,mixed>|null  $new
     */
    public function log(string $action, ?Model $subject = null, ?array $old = null, ?array $new = null, ?User $user = null, bool $system = false): void
    {
        $actor = $system ? null : ($user ?? Auth::user());

        AuditLog::query()->insert([
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $old === null ? null : json_encode($this->clean($old), JSON_UNESCAPED_UNICODE),
            'new_values' => $new === null ? null : json_encode($this->clean($new), JSON_UNESCAPED_UNICODE),
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }

    /** Запись без привязки к модели (например, неудачный вход). */
    public function logRaw(string $action, ?array $new = null, ?User $user = null): void
    {
        $this->log($action, null, null, $new, $user);
    }

    /** @param array<string,mixed> $data */
    private function clean(array $data): array
    {
        foreach ($data as $k => $v) {
            if (in_array($k, self::SECRET_KEYS, true)) {
                unset($data[$k]);
            } elseif (is_array($v)) {
                $data[$k] = $this->clean($v);
            }
        }

        return $data;
    }
}
