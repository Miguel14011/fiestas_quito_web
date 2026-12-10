<?php

namespace App\Services\Core;

use App\Models\AgendaItem;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\Recommendation;
use App\Models\Season;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * CORE · Motor de sugerencias (sección 2.1 del documento de análisis).
 *
 *   puntaje = 0.5 × afinidad_preferencias + 0.3 × afinidad_historial + 0.2 × popularidad
 *
 * Tablas que lee:
 *   seasons, events, event_preferences (etiquetas), user_preferences (pesos),
 *   checkins, event_ratings, agenda_items, recommendations (descartadas)
 * Tabla que escribe:
 *   recommendations
 *
 * Los cálculos son funciones puras (reciben datos ya cargados) para evitar
 * consultas N+1 y poder probarlas de forma aislada.
 */
class RecommendationEngine
{
    public const W_PREFERENCE = 0.5;
    public const W_HISTORY = 0.3;
    public const W_POPULARITY = 0.2;

    /** Cantidad de sugerencias que se guardan ("los mejores"). */
    public const TOP_N = 10;

    /** Calificación asumida si el usuario asistió a la categoría pero no calificó (neutral). */
    public const NEUTRAL_RATING = 3.0;

    /**
     * Genera y guarda las sugerencias del usuario para la temporada.
     *
     * @return Collection<int,Recommendation>
     */
    public function generate(User $user, Season $season): Collection
    {
        // a. Eventos de la temporada no visitados, no agendados y no descartados.
        $candidates = $this->candidateEvents($user, $season);

        // Datos del usuario y de la temporada, cargados una sola vez.
        $weights = $user->preferenceWeights();                      // preference_id => peso
        $history = $this->loadHistory($user);                       // por categoría
        $seasonCheckins = $this->checkinsPerEvent($season);         // event_id => check-ins
        $maxCheckins = (int) ($seasonCheckins->max() ?? 0);

        // b. Puntaje de cada evento filtrado.
        $scored = $candidates->map(function (Event $event) use ($weights, $history, $seasonCheckins, $maxCheckins) {
            $tagIds = $event->tags->pluck('id')->all();

            $pref = $this->calculatePreferenceAffinity($weights, $tagIds);
            $hist = $this->calculateHistoryAffinity($history, $event->category_id);
            $pop = $this->calculatePopularity((int) ($seasonCheckins[$event->id] ?? 0), $maxCheckins);

            return [
                'event' => $event,
                'preference_affinity' => $pref,
                'history_affinity' => $hist,
                'popularity' => $pop,
                'score' => $this->calculateScore($pref, $hist, $pop),
                'reason' => $this->buildReason($event, $weights, $history, (int) ($seasonCheckins[$event->id] ?? 0)),
            ];
        });

        // c. Ordenar de mayor a menor y guardar los mejores con su motivo.
        $best = $scored->filter(fn ($r) => $r['score'] > 0)
            ->sortByDesc('score')
            ->take(self::TOP_N)
            ->values();

        return DB::transaction(function () use ($user, $season, $best) {
            // Se reemplazan las sugerencias vigentes; las descartadas se conservan
            // para que no vuelvan a aparecer.
            Recommendation::where('user_id', $user->id)
                ->where('season_id', $season->id)
                ->whereNull('discarded_at')
                ->delete();

            $now = now();

            return $best->map(fn ($r) => Recommendation::create([
                'user_id' => $user->id,
                'event_id' => $r['event']->id,
                'season_id' => $season->id,
                'score' => round($r['score'], 4),
                'preference_affinity' => round($r['preference_affinity'], 4),
                'history_affinity' => round($r['history_affinity'], 4),
                'popularity' => round($r['popularity'], 4),
                'reason' => $r['reason'],
                'generated_at' => $now,
            ]));
        });
    }

    /**
     * Recalcula las sugerencias que el usuario ya tiene guardadas (y las de la
     * temporada activa) para que reflejen sus preferencias e historial actuales.
     * Las temporadas terminadas no se tocan.
     *
     * @return int cantidad de temporadas recalculadas
     */
    public function refresh(User $user): int
    {
        $seasonIds = $user->recommendations()->distinct()->pluck('season_id');
        if ($active = Season::active()) {
            $seasonIds->push($active->id);
        }

        $seasons = Season::whereIn('id', $seasonIds->unique())->get()
            ->reject(fn (Season $season) => $season->hasEnded());

        $seasons->each(fn (Season $season) => $this->generate($user, $season));

        return $seasons->count();
    }

    // =================================================================== fórmulas

    /**
     * b.1 Afinidad por preferencias (0–1):
     *     suma de pesos coincidentes / suma total de pesos del usuario.
     *
     * @param  array<int,int>  $userWeights  preference_id => peso
     * @param  array<int,int>  $eventTagIds  ids de preferencias con que se etiquetó el evento
     */
    public function calculatePreferenceAffinity(array $userWeights, array $eventTagIds): float
    {
        $total = array_sum($userWeights);
        if ($total <= 0) {
            return 0.0;
        }

        $matched = 0;
        foreach (array_unique($eventTagIds) as $tagId) {
            $matched += $userWeights[$tagId] ?? 0;
        }

        return $matched / $total;
    }

    /**
     * b.2 Afinidad por historial (0–1):
     *     (asistencias en la categoría / total de asistencias) × (calificación promedio en la categoría / 5)
     * Sin historial → 0.
     */
    public function calculateHistoryAffinity(UserHistory $history, int $categoryId): float
    {
        if ($history->totalCheckins === 0) {
            return 0.0;
        }

        $inCategory = $history->checkinsInCategory($categoryId);
        if ($inCategory === 0) {
            return 0.0;
        }

        $avgRating = $history->averageRatingInCategory($categoryId) ?? self::NEUTRAL_RATING;

        return ($inCategory / $history->totalCheckins) * ($avgRating / 5);
    }

    /**
     * b.3 Popularidad (0–1): check-ins del evento / máximo de check-ins entre los eventos de la temporada.
     */
    public function calculatePopularity(int $eventCheckins, int $maxSeasonCheckins): float
    {
        return $maxSeasonCheckins > 0 ? $eventCheckins / $maxSeasonCheckins : 0.0;
    }

    /** b.4 Puntaje final ponderado. */
    public function calculateScore(float $preferenceAffinity, float $historyAffinity, float $popularity): float
    {
        return self::W_PREFERENCE * $preferenceAffinity
            + self::W_HISTORY * $historyAffinity
            + self::W_POPULARITY * $popularity;
    }

    // =================================================================== carga de datos

    /** @return Collection<int,Event> */
    public function candidateEvents(User $user, Season $season): Collection
    {
        return Event::query()
            ->where('season_id', $season->id)
            ->whereNotIn('id', Checkin::select('event_id')->where('user_id', $user->id))
            ->whereNotIn('id', AgendaItem::select('event_id')->where('user_id', $user->id))
            ->whereNotIn('id', Recommendation::select('event_id')
                ->where('user_id', $user->id)->whereNotNull('discarded_at'))
            ->with(['tags', 'category'])
            ->get();
    }

    /** Historial completo del usuario agrupado por categoría (check-ins y calificaciones). */
    public function loadHistory(User $user): UserHistory
    {
        $checkins = DB::table('checkins')
            ->join('events', 'events.id', '=', 'checkins.event_id')
            ->where('checkins.user_id', $user->id)
            ->groupBy('events.category_id')
            ->selectRaw('events.category_id AS cid, COUNT(*) AS n')
            ->pluck('n', 'cid')
            ->map(fn ($n) => (int) $n)->all();

        $ratings = DB::table('event_ratings')
            ->join('events', 'events.id', '=', 'event_ratings.event_id')
            ->where('event_ratings.user_id', $user->id)
            ->groupBy('events.category_id')
            ->selectRaw('events.category_id AS cid, AVG(event_ratings.rating) AS n')
            ->pluck('n', 'cid')
            ->map(fn ($n) => (float) $n)->all();

        return new UserHistory($checkins, $ratings);
    }

    /** @return Collection<int,int> event_id => check-ins (todos los eventos de la temporada) */
    public function checkinsPerEvent(Season $season): Collection
    {
        return DB::table('checkins')
            ->join('events', 'events.id', '=', 'checkins.event_id')
            ->where('events.season_id', $season->id)
            ->groupBy('checkins.event_id')
            ->selectRaw('checkins.event_id AS eid, COUNT(*) AS n')
            ->pluck('n', 'eid')
            ->map(fn ($n) => (int) $n);
    }

    // =================================================================== motivo

    /**
     * Ej.: "Coincide con tu preferencia por Gastronomía y Centro Histórico; asististe a 3 eventos de Gastronomía".
     *
     * @param  array<int,int>  $weights
     */
    public function buildReason(Event $event, array $weights, UserHistory $history, int $eventCheckins): string
    {
        $parts = [];

        $matched = $event->tags
            ->filter(fn ($tag) => isset($weights[$tag->id]))
            ->sortByDesc(fn ($tag) => $weights[$tag->id])
            ->pluck('name')
            ->take(3)
            ->all();

        if ($matched) {
            $last = array_pop($matched);
            $list = $matched ? implode(', ', $matched).' y '.$last : $last;
            $parts[] = "Coincide con tu preferencia por {$list}";
        }

        $inCategory = $history->checkinsInCategory($event->category_id);
        if ($inCategory > 0) {
            $parts[] = sprintf('asististe a %d evento%s de %s', $inCategory, $inCategory === 1 ? '' : 's', $event->category->name);
        }

        if (! $parts && $eventCheckins > 0) {
            $parts[] = "Popular en la temporada ({$eventCheckins} check-ins)";
        }

        $reason = $parts ? ucfirst(implode('; ', $parts)) : 'Evento destacado de la temporada';

        return mb_strimwidth($reason, 0, 200, '…');
    }
}
