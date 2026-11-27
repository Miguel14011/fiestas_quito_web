<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Season extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'description', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function benefits(): HasMany
    {
        return $this->hasMany(Benefit::class);
    }

    /** Temporada activa = la que contiene la fecha actual dentro de su rango. */
    public function isActive(?Carbon $date = null): bool
    {
        $date = ($date ?? now())->toDateString();

        return $this->start_date->toDateString() <= $date && $date <= $this->end_date->toDateString();
    }

    public function hasEnded(?Carbon $date = null): bool
    {
        return $this->end_date->toDateString() < ($date ?? now())->toDateString();
    }

    public function scopeActiveOn(Builder $query, ?Carbon $date = null): Builder
    {
        $date = ($date ?? now())->toDateString();

        return $query->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date);
    }

    public static function active(): ?self
    {
        return static::query()->activeOn()->orderBy('start_date')->first();
    }

    public function label(): string
    {
        return sprintf('%s (%s - %s)', $this->name, $this->start_date->format('d/m/Y'), $this->end_date->format('d/m/Y'));
    }
}
