<?php

namespace App\Http\Controllers\Attendee;

use App\Enums\BenefitStatus;
use App\Http\Controllers\Controller;
use App\Models\Season;
use App\Models\UserBenefit;
use App\Services\Core\BenefitEvaluator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Mis beneficios" (Figura 3). Consultar beneficios «include» Evaluar reglas. */
class BenefitController extends Controller
{
    public function __construct(private BenefitEvaluator $evaluator) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $this->evaluator->expireEndedSeasons();
        if ($season = Season::active()) {
            $this->evaluator->evaluate($user, $season);
        }

        $items = $user->userBenefits()->with(['benefit.partner', 'benefit.season', 'benefit.rules.preference'])
            ->orderByDesc('granted_at')->get()
            ->map(fn (UserBenefit $ub) => [
                'id' => $ub->id,
                'name' => $ub->benefit->name,
                'partner' => $ub->benefit->partner->name,
                'season' => $ub->benefit->season->name,
                'expires' => $ub->benefit->season->end_date->format('d/m/Y'),
                'status' => $ub->status->value,
                'granted_at' => $ub->granted_at->format('d/m/Y'),
                'redeemed_at' => $ub->redeemed_at?->format('d/m/Y H:i'),
                'code' => $ub->status === BenefitStatus::CANJEADO ? $ub->redeem_code : null,
                'rules' => $ub->benefit->rules->map->describe(),
            ]);

        return Inertia::render('Attendee/Benefits', ['benefits' => $items]);
    }

    public function redeem(Request $request, UserBenefit $userBenefit)
    {
        abort_unless($userBenefit->user_id === $request->user()->id, 403);

        if ($userBenefit->status !== BenefitStatus::DISPONIBLE) {
            return back()->with('error', 'Este beneficio ya no está disponible.');
        }

        $userBenefit->redeem();

        return back()->with('success', "Beneficio canjeado. Presenta el código {$userBenefit->redeem_code} en el local del aliado.");
    }
}
