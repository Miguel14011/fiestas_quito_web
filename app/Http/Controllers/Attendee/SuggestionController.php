<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\Recommendation;
use App\Models\Season;
use App\Services\Core\RecommendationEngine;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Sugerencias para ti" (Figura 2). Usa el RecommendationEngine (Core). */
class SuggestionController extends Controller
{
    public function __construct(private RecommendationEngine $engine) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $seasons = Season::orderBy('start_date')->get();
        $active = Season::active();
        $season = $seasons->firstWhere('id', (int) $request->query('season')) ?? $active ?? $seasons->first();

        // Primera visita: si no hay sugerencias generadas para la temporada, se generan.
        if ($season && ! $user->recommendations()->where('season_id', $season->id)->exists()) {
            $this->engine->generate($user, $season);
        }

        $agenda = $user->agendaItems()->pluck('event_id')->all();
        $suggestions = $season ? $user->getSuggestions($season) : collect();

        return Inertia::render('Attendee/Suggestions', [
            'seasons' => $seasons->map(fn (Season $s) => ['id' => $s->id, 'label' => $s->label(), 'active' => $s->isActive()]),
            'season' => $season ? ['id' => $season->id, 'label' => $season->label(), 'active' => $season->isActive()] : null,
            'hasPreferences' => $user->userPreferences()->exists(),
            'weights' => [
                'preference' => RecommendationEngine::W_PREFERENCE,
                'history' => RecommendationEngine::W_HISTORY,
                'popularity' => RecommendationEngine::W_POPULARITY,
            ],
            'stats' => [
                'suggested' => $suggestions->count(),
                'checkins' => $season ? $user->countCheckins($season) : 0,
                'benefits' => $season ? $user->getEligibleBenefits($season)->count() : 0,
            ],
            'generatedAt' => $suggestions->first()?->generated_at?->format('d/m/Y H:i'),
            'suggestions' => $suggestions->map(fn (Recommendation $r) => [
                'id' => $r->id,
                'event_id' => $r->event_id,
                'title' => $r->event->title,
                'category' => $r->event->category->name,
                'zone' => $r->event->zone->name,
                'start_at' => $r->event->start_at->format('d/m/Y H:i'),
                'score' => $r->score,
                'preference_affinity' => $r->preference_affinity,
                'history_affinity' => $r->history_affinity,
                'popularity' => $r->popularity,
                'reason' => $r->reason,
                'in_agenda' => in_array($r->event_id, $agenda),
            ])->values(),
        ]);
    }

    /** Botón "Actualizar": vuelve a ejecutar el motor. */
    public function generate(Request $request)
    {
        $season = Season::findOrFail((int) $request->input('season_id'));
        $created = $this->engine->generate($request->user(), $season);

        return redirect("/sugerencias?season={$season->id}")
            ->with('success', "Se generaron {$created->count()} sugerencias para {$season->name}.");
    }

    public function discard(Request $request, Recommendation $recommendation)
    {
        abort_unless($recommendation->user_id === $request->user()->id, 403);
        $recommendation->update(['discarded_at' => now()]);

        return back()->with('success', 'Sugerencia descartada; no volverá a aparecer.');
    }
}
