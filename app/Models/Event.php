<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'code', 'title', 'description', 'start_at', 'end_at', 'price',
        'season_id', 'category_id', 'zone_id', 'organizer_id',
    ];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'price' => 'decimal:2'];
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /** Etiquetas del evento: preferencias del catálogo (tabla event_preferences). */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Preference::class, 'event_preferences');
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(EventRating::class);
    }

    public function agendaItems(): HasMany
    {
        return $this->hasMany(AgendaItem::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    /**
     * Sincroniza las etiquetas del evento. Además de las elegidas por el organizador,
     * se agregan automáticamente las preferencias de tipo CATEGORIA y ZONA que
     * apuntan a la categoría y zona del evento (preferences.category_id / zone_id).
     *
     * @param  array<int,int>  $preferenceIds
     */
    public function syncTags(array $preferenceIds): void
    {
        $implied = Preference::query()
            ->where(fn ($q) => $q->where('category_id', $this->category_id)->where('type', 'CATEGORIA'))
            ->orWhere(fn ($q) => $q->where('zone_id', $this->zone_id)->where('type', 'ZONA'))
            ->pluck('id')->all();

        $this->tags()->sync(array_values(array_unique(array_merge(array_map('intval', $preferenceIds), $implied))));
    }

    public function isFinished(): bool
    {
        return $this->end_at->isPast();
    }

    public function countCheckins(): int
    {
        return $this->checkins()->count();
    }

    public function averageRating(): ?float
    {
        $avg = $this->ratings()->avg('rating');

        return $avg === null ? null : round((float) $avg, 2);
    }
}
