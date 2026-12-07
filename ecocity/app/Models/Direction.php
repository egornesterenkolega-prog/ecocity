<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'slug', 'description', 'placeholder_image', 'sort_order'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** Количество опубликованных (не черновиков) мероприятий: ->withCount('publishedEvents'). */
    public function publishedEvents(): HasMany
    {
        return $this->hasMany(Event::class)->where('status', '!=', EventStatus::Draft->value);
    }

    public function getPlaceholderUrlAttribute(): string
    {
        return asset('img/events/'.$this->placeholder_image);
    }
}
