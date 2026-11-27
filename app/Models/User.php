<?php

namespace App\Models;

use App\Enums\BenefitStatus;
use App\Enums\RoleCode;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['email', 'first_name', 'last_name', 'password', 'birth_date', 'role_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'password' => 'hashed'];
    }

    // ---------------------------------------------------------------- relaciones

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Eventos que organiza (rol ORGANIZADOR). */
    public function organizedEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    public function userPreferences(): HasMany
    {
        return $this->hasMany(UserPreference::class);
    }

    public function preferences(): BelongsToMany
    {
        return $this->belongsToMany(Preference::class, 'user_preferences')->withPivot('weight');
    }

    public function agendaItems(): HasMany
    {
        return $this->hasMany(AgendaItem::class);
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(EventRating::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function userBenefits(): HasMany
    {
        return $this->hasMany(UserBenefit::class);
    }

    // ---------------------------------------------------------------- helpers

    public function hasRole(RoleCode|string ...$codes): bool
    {
        $mine = $this->role?->code;
        foreach ($codes as $code) {
            if ($mine === ($code instanceof RoleCode ? $code->value : $code)) {
                return true;
            }
        }

        return false;
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /** @return array<int,int> preference_id => peso */
    public function preferenceWeights(): array
    {
        return $this->userPreferences()->pluck('weight', 'preference_id')->map(fn ($w) => (int) $w)->all();
    }

    /** Check-ins del usuario en eventos de la temporada. */
    public function countCheckins(Season $season): int
    {
        return $this->checkins()->whereHas('event', fn ($q) => $q->where('season_id', $season->id))->count();
    }

    /** @return Collection<int,Recommendation> */
    public function getSuggestions(Season $season): Collection
    {
        return $this->recommendations()->visible()->where('season_id', $season->id)
            ->with(['event.category', 'event.zone'])->orderByDesc('score')->get();
    }

    /** @return Collection<int,UserBenefit> */
    public function getEligibleBenefits(Season $season): Collection
    {
        return $this->userBenefits()->where('status', BenefitStatus::DISPONIBLE)
            ->whereHas('benefit', fn ($q) => $q->where('season_id', $season->id))->get();
    }
}
