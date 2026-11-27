<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use App\Services\Core\BenefitEvaluator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Reporte de beneficios otorgados y canjeados por temporada y aliado (Figura 4). */
class ReportController extends Controller
{
    public function index(Request $request, BenefitEvaluator $evaluator): Response
    {
        $evaluator->expireEndedSeasons();

        $seasons = Season::orderBy('start_date')->get();
        $season = $seasons->firstWhere('id', (int) $request->query('season')) ?? Season::active() ?? $seasons->first();

        // benefits ⋈ partners ⟕ user_benefits, agrupado por beneficio
        $rows = $season ? DB::table('benefits')
            ->join('partners', 'partners.id', '=', 'benefits.partner_id')
            ->leftJoin('user_benefits', 'user_benefits.benefit_id', '=', 'benefits.id')
            ->where('benefits.season_id', $season->id)
            ->groupBy('benefits.id', 'benefits.name', 'partners.name')
            ->orderBy('partners.name')
            ->selectRaw("partners.name AS partner, benefits.name AS benefit,
                COUNT(user_benefits.id) AS granted,
                SUM(CASE WHEN user_benefits.status = 'CANJEADO' THEN 1 ELSE 0 END) AS redeemed,
                SUM(CASE WHEN user_benefits.status = 'VENCIDO' THEN 1 ELSE 0 END) AS expired,
                SUM(CASE WHEN user_benefits.status = 'DISPONIBLE' THEN 1 ELSE 0 END) AS available")
            ->get()
            ->map(fn ($r) => [
                'partner' => $r->partner, 'benefit' => $r->benefit,
                'granted' => (int) $r->granted, 'redeemed' => (int) $r->redeemed,
                'expired' => (int) $r->expired, 'available' => (int) $r->available,
                'rate' => $r->granted ? round($r->redeemed * 100 / $r->granted) : 0,
            ]) : collect();

        $granted = $rows->sum('granted');
        $redeemed = $rows->sum('redeemed');

        return Inertia::render('Admin/Report', [
            'seasons' => $seasons->map(fn ($s) => ['id' => $s->id, 'label' => $s->label()]),
            'season' => $season ? ['id' => $season->id, 'label' => $season->label()] : null,
            'totals' => [
                'granted' => $granted, 'redeemed' => $redeemed,
                'rate' => $granted ? round($redeemed * 100 / $granted) : 0,
            ],
            'rows' => $rows,
        ]);
    }
}
