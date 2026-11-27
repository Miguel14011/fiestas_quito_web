<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabla de sugerencias (Core): salida del RecommendationEngine. */
class Recommendation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'score', 'preference_affinity', 'history_affinity', 'popularity',
        'reason', 'generated_at', 'discarded_at', 'user_id', 'event_id', 'season_id',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'preference_affinity' => 'float',
            'history_affinity' => 'float',
            'popularity' => 'float',
            'generated_at' => 'datetime',
            'discarded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('discarded_at');
    }
}
