<?php

namespace Tests\Feature;

use App\Models\AgendaItem;
use App\Models\Recommendation;
use App\Services\Core\RecommendationEngine;
use App\Services\Core\UserHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationEngineTest extends TestCase
{
    use CoreFixtures, RefreshDatabase;

    private RecommendationEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCore();
        $this->engine = new RecommendationEngine;
    }

    public function test_formulas_puras(): void
    {
        // afinidad_preferencias = coincidentes / total
        $this->assertEqualsWithDelta(8 / 10, $this->engine->calculatePreferenceAffinity([1 => 5, 2 => 3, 3 => 2], [1, 2]), 1e-9);
        $this->assertSame(0.0, $this->engine->calculatePreferenceAffinity([], [1, 2]));

        // afinidad_historial = (en categoría / total) × (promedio / 5)
        $h = new UserHistory([10 => 3, 20 => 1], [10 => 4.0]);
        $this->assertEqualsWithDelta(0.75 * 0.8, $this->engine->calculateHistoryAffinity($h, 10), 1e-9);
        $this->assertSame(0.0, $this->engine->calculateHistoryAffinity(new UserHistory, 10));
        // Asistió pero no calificó → calificación neutral 3
        $this->assertEqualsWithDelta(0.25 * 0.6, $this->engine->calculateHistoryAffinity($h, 20), 1e-9);

        // popularidad
        $this->assertEqualsWithDelta(0.5, $this->engine->calculatePopularity(2, 4), 1e-9);
        $this->assertSame(0.0, $this->engine->calculatePopularity(0, 0));

        // puntaje
        $this->assertEqualsWithDelta(0.5 * 0.8 + 0.3 * 0.6 + 0.2 * 0.5, $this->engine->calculateScore(0.8, 0.6, 0.5), 1e-9);
    }

    public function test_genera_sugerencias_con_puntaje_esperado_y_motivo(): void
    {
        $user = $this->makeUser(weights: ['GASTRO' => 5, 'MUSICA' => 3, 'FAMILIAR' => 2]); // total 10

        // Historial: 2 asistencias en Gastronomía (5 y 3 → prom 4) y 2 en Música (sin calificar).
        $this->attend($user, $popular = $this->makeEvent('GASTRO'), 5);
        $this->attend($user, $this->makeEvent('GASTRO'), 3);
        $this->attend($this->makeUser(), $popular);           // máximo de la temporada = 2 check-ins
        $this->attend($user, $this->makeEvent('MUSICA'));
        $this->attend($user, $this->makeEvent('MUSICA'));

        $target = $this->makeEvent('GASTRO', ['FAMILIAR']);   // etiquetas: Gastronomía + Familiar
        // Popularidad: el target tiene 1 check-in de otro usuario; el máximo de la temporada es 2.
        $this->attend($this->makeUser(), $target);

        $recs = $this->engine->generate($user, $this->season);

        // Los 4 eventos visitados no se sugieren.
        $this->assertCount(1, $recs);
        $r = $recs->first();
        $this->assertSame($target->id, $r->event_id);

        $pref = 7 / 10;               // 5 + 2 de 10
        $hist = (2 / 4) * (4 / 5);    // 0.4
        $pop = 1 / 2;
        $this->assertEqualsWithDelta($pref, $r->preference_affinity, 1e-4);
        $this->assertEqualsWithDelta($hist, $r->history_affinity, 1e-4);
        $this->assertEqualsWithDelta($pop, $r->popularity, 1e-4);
        $this->assertEqualsWithDelta(0.5 * $pref + 0.3 * $hist + 0.2 * $pop, $r->score, 1e-4); // 0.57

        $this->assertStringContainsString('Gastronomía', $r->reason);
        $this->assertStringContainsString('asististe a 2 eventos', $r->reason);
    }

    public function test_excluye_agendados_y_descartados_y_ordena(): void
    {
        $user = $this->makeUser(weights: ['GASTRO' => 5, 'MUSICA' => 1]);
        $gastro = $this->makeEvent('GASTRO');
        $musica = $this->makeEvent('MUSICA');
        $agendado = $this->makeEvent('GASTRO');
        AgendaItem::create(['user_id' => $user->id, 'event_id' => $agendado->id]);

        $recs = $this->engine->generate($user, $this->season);
        $this->assertSame([$gastro->id, $musica->id], $recs->pluck('event_id')->all());

        // Descartar: no vuelve a aparecer al regenerar.
        Recommendation::where('event_id', $gastro->id)->update(['discarded_at' => now()]);
        $recs = $this->engine->generate($user, $this->season);
        $this->assertSame([$musica->id], $recs->pluck('event_id')->all());
        $this->assertDatabaseHas('recommendations', ['event_id' => $gastro->id, 'user_id' => $user->id]);
    }

    public function test_usuario_sin_historial_usa_solo_preferencias_y_popularidad(): void
    {
        $user = $this->makeUser(weights: ['MUSICA' => 4]);
        $event = $this->makeEvent('MUSICA');

        $r = $this->engine->generate($user, $this->season)->first();
        $this->assertSame(0.0, $r->history_affinity);
        $this->assertEqualsWithDelta(0.5, $r->score, 1e-4); // 0.5 × 1 + 0 + 0
        $this->assertSame($event->id, $r->event_id);
    }
}
