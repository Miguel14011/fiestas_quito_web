<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Beneficio de un negocio aliado en una temporada (Core). */
class Benefit extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'description', 'partner_id', 'season_id'];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(BenefitRule::class);
    }

    public function userBenefits(): HasMany
    {
        return $this->hasMany(UserBenefit::class);
    }

    /**
     * El usuario es elegible si cumple TODAS las reglas del beneficio.
     * Un beneficio sin reglas no se otorga automáticamente.
     *
     * @param  array<int,int>  $userWeights  preference_id => peso del usuario
     */
    public function isEligible(User $user, ?array $userWeights = null, ?int $seasonCheckins = null): bool
    {
        $rules = $this->relationLoaded('rules') ? $this->rules : $this->rules()->get();
        if ($rules->isEmpty()) {
            return false;
        }

        $userWeights ??= $user->preferenceWeights();
        $seasonCheckins ??= $user->countCheckins($this->season);

        return $rules->every(fn (BenefitRule $rule) => $rule->isSatisfiedBy($userWeights, $seasonCheckins));
    }
}
