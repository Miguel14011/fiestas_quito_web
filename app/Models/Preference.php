<?php

namespace App\Models;

use App\Enums\PreferenceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Preference extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'type', 'category_id', 'zone_id'];

    protected function casts(): array
    {
        return ['type' => PreferenceType::class];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /** Eventos etiquetados con esta preferencia (event_preferences). */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_preferences');
    }

    public function userPreferences(): HasMany
    {
        return $this->hasMany(UserPreference::class);
    }
}
