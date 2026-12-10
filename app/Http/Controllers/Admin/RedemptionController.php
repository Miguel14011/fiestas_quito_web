<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BenefitStatus;
use App\Http\Controllers\Controller;
use App\Models\UserBenefit;
use App\Services\Core\BenefitEvaluator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Validación de canjes. El asistente presenta su código en el local del aliado
 * y el administrador lo valida aquí: solo entonces el beneficio pasa
 * DISPONIBLE → CANJEADO. El asistente ya no puede canjear por su cuenta.
 */
class RedemptionController extends Controller
{
    public function index(Request $request, BenefitEvaluator $evaluator): Response
    {
        $evaluator->expireEndedSeasons();

        $code = strtoupper(trim((string) $request->query('code', '')));
        $found = $code === '' ? null : UserBenefit::with(['user', 'benefit.partner', 'benefit.season'])
            ->where('redeem_code', $code)->first();

        $recent = UserBenefit::with(['user', 'benefit.partner'])
            ->where('status', BenefitStatus::CANJEADO)
            ->orderByDesc('redeemed_at')->limit(15)->get();

        return Inertia::render('Admin/Redeem', [
            'code' => $code,
            'searched' => $code !== '',
            'found' => $found ? $this->present($found) : null,
            'recent' => $recent->map(fn (UserBenefit $ub) => $this->present($ub)),
        ]);
    }

    public function redeem(UserBenefit $userBenefit)
    {
        if ($userBenefit->status !== BenefitStatus::DISPONIBLE) {
            return back()->with('error', 'Este beneficio no se puede canjear: está '.strtolower($userBenefit->status->value).'.');
        }

        $userBenefit->redeem();

        return redirect('/admin/canjes?code='.urlencode($userBenefit->redeem_code))
            ->with('success', "Canje confirmado: «{$userBenefit->benefit->name}» para {$userBenefit->user->fullName()}.");
    }

    private function present(UserBenefit $ub): array
    {
        return [
            'id' => $ub->id,
            'code' => $ub->redeem_code,
            'status' => $ub->status->value,
            'benefit' => $ub->benefit->name,
            'partner' => $ub->benefit->partner->name,
            'season' => $ub->benefit->season?->name,
            'expires' => $ub->benefit->season?->end_date->format('d/m/Y'),
            'user' => $ub->user->fullName(),
            'email' => $ub->user->email,
            'granted_at' => $ub->granted_at->format('d/m/Y'),
            'redeemed_at' => $ub->redeemed_at?->format('d/m/Y H:i'),
        ];
    }
}
