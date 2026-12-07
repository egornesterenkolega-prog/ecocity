<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    /** status, version, cancel_reason, image, created_by — не из запроса напрямую. */
    protected $fillable = [
        'title', 'direction_id', 'description', 'starts_at', 'ends_at', 'address',
        'capacity', 'registration_starts_at', 'registration_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'capacity' => 'integer',
            'version' => 'integer',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', RegistrationStatus::Confirmed->value);
    }

    public function waitlistRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', RegistrationStatus::Waitlist->value);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** Добавляет occupied_seats (сумма людей в подтверждённых регистрациях) и waitlist_count без N+1. */
    public function scopeWithSeats(Builder $q): Builder
    {
        return $q->withSum('confirmedRegistrations as occupied_seats', 'members_count')
            ->withCount('waitlistRegistrations as waitlist_count');
    }

    /** Опубликованные = не черновики. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('events.status', '!=', EventStatus::Draft->value);
    }

    /** Занятые места: из withSeats(), либо отдельным запросом. */
    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return (int) $this->confirmedRegistrations()->sum('members_count');
    }

    public function freeSeats(): int
    {
        return max(0, $this->capacity - $this->occupiedSeats());
    }

    /** Приём регистраций реально идёт (статус + период), независимо от планировщика. */
    public function isRegistrationActive(): bool
    {
        $now = now();

        return $this->status === EventStatus::RegistrationOpen
            && $now->gte($this->registration_starts_at)
            && $now->lt($this->registration_ends_at);
    }

    public function imageUrl(bool $thumb = false): string
    {
        if ($this->image) {
            return Storage::disk('public')->url('events/'.$this->image.($thumb ? '-thumb' : '-full').'.webp');
        }

        return $this->direction->placeholder_url;
    }

    public function metaDescription(): string
    {
        return Text::metaDescription($this->description);
    }
}
