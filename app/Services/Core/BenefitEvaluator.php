<?php

namespace App\Services\Core;

use App\Enums\BenefitStatus;
use App\Models\Benefit;
use App\Models\Season;
use App\Models\User;
use App\Models\UserBenefit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * CORE · Asignación de beneficios por temporada (sección 2.2 del documento de análisis).
 *
 * Tablas que lee:   benefits, benefit_rules, user_preferences, checkins, events
 * Tabla que escribe: user_benefits
 */
class BenefitEvaluator
{
    /**
     * Evalúa los beneficios de la temporada y otorga los que el usuario cumple.
     *
     * @return Collection<int,UserBenefit> beneficios otorgados en esta evaluación
     */
    public function evaluate(User $user, Season $season, ?Carbon $asOf = null): Collection
    {
        // No se otorgan beneficios de temporadas que ya terminaron.
        if ($season->hasEnded($asOf)) {
            return collect();
        }

        // a. Beneficios de la temporada que el usuario todavía no posee.
        $benefits = Benefit::query()
            ->where('season_id', $season->id)
            ->whereDoesntHave('userBenefits', fn ($q) => $q->where('user_id', $user->id))
            ->with('rules')
            ->get();

        if ($benefits->isEmpty()) {
            return collect();
        }

        // Datos del usuario (se cargan una sola vez para todas las reglas).
        $weights = $user->preferenceWeights();
        $seasonCheckins = $user->countCheckins($season);

        // b. Evaluar TODAS las reglas de cada beneficio. c. Otorgar como DISPONIBLE.
        return DB::transaction(fn () => $benefits
            ->filter(fn (Benefit $benefit) => $benefit->isEligible($user, $weights, $seasonCheckins))
            ->map(fn (Benefit $benefit) => UserBenefit::create([
                'user_id' => $user->id,
                'benefit_id' => $benefit->id,
                'status' => BenefitStatus::DISPONIBLE,
                'granted_at' => $asOf ?? now(),
                'redeem_code' => $this->newRedeemCode(),
            ]))
            ->values());
    }

    /**
     * Si la temporada terminó, los beneficios DISPONIBLES pasan a VENCIDO.
     *
     * @return int cantidad de beneficios vencidos
     */
    public function expireBenefits(Season $season, ?Carbon $asOf = null): int
    {
        if (! $season->hasEnded($asOf)) {
            return 0;
        }

        return UserBenefit::query()
            ->where('status', BenefitStatus::DISPONIBLE)
            ->whereIn('benefit_id', Benefit::select('id')->where('season_id', $season->id))
            ->update(['status' => BenefitStatus::VENCIDO]);
    }

    /** Vence los beneficios de todas las temporadas terminadas. */
    public function expireEndedSeasons(?Carbon $asOf = null): int
    {
        $date = ($asOf ?? now())->toDateString();

        return Season::whereDate('end_date', '<', $date)->get()
            ->sum(fn (Season $season) => $this->expireBenefits($season, $asOf));
    }

    private function newRedeemCode(): string
    {
        do {
            $code = 'FQL-'.strtoupper(Str::random(8));
        } while (UserBenefit::where('redeem_code', $code)->exists());

        return $code;
    }
}
