<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BenefitRule extends Model
{
    public $timestamps = false;

    protected $fillable = ['min_weight', 'min_checkins', 'benefit_id', 'preference_id'];

    protected function casts(): array
    {
        return ['min_weight' => 'integer', 'min_checkins' => 'integer'];
    }

    public function benefit(): BelongsTo
    {
        return $this->belongsTo(Benefit::class);
    }

    public function preference(): BelongsTo
    {
        return $this->belongsTo(Preference::class);
    }

    /**
     * 1. Si la regla exige preferencia: el usuario debe tenerla con peso >= min_weight.
     * 2. El usuario debe tener al menos min_checkins check-ins en la temporada.
     *
     * @param  array<int,int>  $userWeights  preference_id => peso
     */
    public function isSatisfiedBy(array $userWeights, int $seasonCheckins): bool
    {
        if ($this->preference_id !== null) {
            $weight = $userWeights[$this->preference_id] ?? 0;
            if ($weight < ($this->min_weight ?? 1)) {
                return false;
            }
        }

        return $seasonCheckins >= (int) $this->min_checkins;
    }

    /** Texto legible: "Preferencia «Música» con peso ≥ 5 y 2 check-ins". */
    public function describe(): string
    {
        $parts = [];
        if ($this->preference_id) {
            $parts[] = sprintf('Preferencia "%s" con peso %d o más', $this->preference?->name, $this->min_weight ?? 1);
        }
        if ($this->min_checkins > 0) {
            $parts[] = sprintf('%d check-in%s o más en la temporada', $this->min_checkins, $this->min_checkins === 1 ? '' : 's');
        }

        return $parts ? implode(' y ', $parts) : 'Sin condiciones';
    }
}
