<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Enums\VolunteerApplicationStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    /** status, decided_by, user_id и пр. устанавливаются только сервисом. */
    protected $fillable = [
        'name', 'email', 'phone', 'format', 'team_name', 'direction_id', 'time_slots', 'comment', 'consent',
    ];

    protected function casts(): array
    {
        return [
            'status' => VolunteerApplicationStatus::class,
            'format' => ParticipationFormat::class,
            'consent' => 'boolean',
            'decided_at' => 'datetime',
        ];
    }

    /** time_slots: MySQL SET <-> массив строк. */
    protected function timeSlots(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v === null || $v === '' ? [] : explode(',', $v),
            set: fn ($v) => is_array($v) ? implode(',', $v) : $v,
        );
    }

    /** @return list<string> подписи удобного времени */
    public function timeSlotLabels(): array
    {
        return array_map(fn (string $s) => TimeSlot::from($s)->label(), $this->time_slots);
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
