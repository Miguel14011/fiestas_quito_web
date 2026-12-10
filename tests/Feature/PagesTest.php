<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Preference;
use App\Models\Season;
use App\Models\User;
use App\Models\UserBenefit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Recorre todas las páginas con los datos del seeder y prueba el flujo del Core vía HTTP. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Las temporadas del seeder usan el año actual: se fija una fecha dentro de
        // "Fiestas de Quito" para que las pruebas no dependan del día en que se ejecutan.
        $this->travelTo(Carbon::create(now()->year, 11, 26, 12));
        $this->seed();
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_paginas_por_rol(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/sugerencias')->assertRedirect('/login');

        foreach (['/cartelera', '/preferencias', '/sugerencias', '/historial', '/beneficios'] as $url) {
            $this->as('maria@fiestasquito.ec')->get($url)->assertOk();
        }
        $this->as('maria@fiestasquito.ec')->get('/admin/reporte')->assertForbidden();
        $this->as('maria@fiestasquito.ec')->get('/admin/canjes')->assertForbidden();

        $this->as('organizador@fiestasquito.ec')->get('/eventos')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Catalog')->where('title', 'Mis eventos'));

        foreach (['usuarios', 'temporadas', 'categorias', 'zonas', 'preferencias', 'aliados', 'beneficios', 'reporte', 'canjes'] as $u) {
            $this->as('admin@fiestasquito.ec')->get("/admin/$u")->assertOk();
        }
        $this->as('admin@fiestasquito.ec')->get('/eventos')->assertOk();
    }

    public function test_sugerencias_de_la_temporada_activa(): void
    {
        $this->as('maria@fiestasquito.ec')->get('/sugerencias')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Attendee/Suggestions')->has('suggestions', 10)
                ->where('suggestions.0.title', 'Feria de comida quiteña'));
    }

    // ------------------------------------------------------------ riesgo 1: check-in

    public function test_checkin_otorga_beneficio_y_el_admin_confirma_el_canje(): void
    {
        $user = User::where('email', 'nuevo@fiestasquito.ec')->first();
        $events = Event::where('season_id', Season::active()->id)->orderBy('start_at')->take(3)->get();

        // "Descuento en transporte": 3 check-ins o más en la temporada (cada uno durante su evento).
        foreach ($events as $e) {
            $this->travelTo($e->start_at->copy()->addMinutes(30));
            $this->actingAs($user)->post("/eventos/{$e->id}/checkin", ['code' => strtolower($e->checkin_code)])
                ->assertRedirect()->assertSessionHas('success');
        }
        $ub = UserBenefit::where('user_id', $user->id)->whereHas('benefit', fn ($q) => $q->where('code', 'B-TRANSP'))->first();
        $this->assertNotNull($ub);

        // Riesgo 2: el asistente ya no puede canjear por su cuenta.
        $this->actingAs($user)->post("/beneficios/{$ub->id}/canjear")->assertNotFound();
        $this->assertSame('DISPONIBLE', $ub->fresh()->status->value);

        // Ve su código para presentarlo en el local.
        $this->actingAs($user)->get('/beneficios')
            ->assertInertia(fn (Assert $p) => $p->where('benefits.0.code', $ub->redeem_code));

        // El admin lo busca por código y confirma el canje.
        $this->as('admin@fiestasquito.ec')->get('/admin/canjes?code='.strtolower($ub->redeem_code))
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Redeem')->where('found.id', $ub->id)->where('found.status', 'DISPONIBLE'));
        $this->as('admin@fiestasquito.ec')->post("/admin/canjes/{$ub->id}")->assertRedirect()->assertSessionHas('success');
        $this->assertSame('CANJEADO', $ub->fresh()->status->value);

        // No se puede canjear dos veces.
        $this->as('admin@fiestasquito.ec')->post("/admin/canjes/{$ub->id}")->assertSessionHas('error');

        // Calificar requiere check-in
        $this->actingAs($user)->post("/eventos/{$events[0]->id}/calificar", ['rating' => 5])->assertSessionHas('success');
    }

    public function test_checkin_exige_codigo_correcto_y_ventana_de_horario(): void
    {
        $user = User::where('email', 'nuevo@fiestasquito.ec')->first();
        $event = Event::where('title', 'Gran desfile de la Fundación')->first();   // 5/12 09:00–14:00

        $attempt = fn (?string $code) => $this->actingAs($user)->post("/eventos/{$event->id}/checkin", ['code' => $code]);

        // Antes de que abra (más de 1 h antes del inicio), aunque el código sea correcto.
        $this->travelTo($event->start_at->copy()->subHours(2));
        $attempt($event->checkin_code)->assertSessionHas('error');

        // Durante el evento: sin código o con código incorrecto se rechaza.
        $this->travelTo($event->start_at->copy()->addHour());
        $attempt(null)->assertSessionHas('error');
        $attempt('ZZZZZZ')->assertSessionHas('error');
        $this->assertDatabaseMissing('checkins', ['user_id' => $user->id, 'event_id' => $event->id]);

        // Después de que termina.
        $this->travelTo($event->end_at->copy()->addMinute());
        $attempt($event->checkin_code)->assertSessionHas('error');
        $this->assertDatabaseMissing('checkins', ['user_id' => $user->id, 'event_id' => $event->id]);

        // Se abre 1 h antes del inicio.
        $this->travelTo($event->start_at->copy()->subMinutes(Event::CHECKIN_EARLY_MINUTES));
        $attempt($event->checkin_code)->assertSessionHas('success');
        $this->assertDatabaseHas('checkins', ['user_id' => $user->id, 'event_id' => $event->id]);
    }

    public function test_no_se_agenda_un_evento_terminado(): void
    {
        $user = User::where('email', 'nuevo@fiestasquito.ec')->first();
        $past = Event::where('end_at', '<', now())->first();

        $this->actingAs($user)->post("/eventos/{$past->id}/agendar")->assertSessionHas('error');
        $this->assertDatabaseMissing('agenda_items', ['user_id' => $user->id, 'event_id' => $past->id]);
    }

    public function test_el_codigo_de_checkin_solo_lo_ve_el_organizador(): void
    {
        $org = User::where('email', 'organizador@fiestasquito.ec')->first();
        $event = Event::where('organizer_id', $org->id)->orderBy('start_at')->first();

        $this->actingAs($org)->get('/eventos')
            ->assertInertia(fn (Assert $p) => $p->where('items.0.row.checkin_code', $event->checkin_code));

        // La cartelera del asistente no lo expone.
        $page = $this->as('nuevo@fiestasquito.ec')->get('/cartelera')->getContent();
        $this->assertStringNotContainsString($event->checkin_code, $page);
    }

    // ------------------------------------------------------------ riesgo 4: organizador del evento

    public function test_organizador_solo_edita_sus_eventos(): void
    {
        $org = User::where('email', 'organizador@fiestasquito.ec')->first();
        $ajeno = Event::where('organizer_id', '!=', $org->id)->first();
        $this->actingAs($org)->delete("/eventos/{$ajeno->id}")->assertForbidden();

        $data = [
            'code' => 'NEW-1', 'title' => 'Nuevo', 'start_at' => '2026-12-01T10:00', 'end_at' => '2026-12-01T12:00', 'price' => 0,
            'season_id' => $ajeno->season_id, 'category_id' => $ajeno->category_id, 'zone_id' => $ajeno->zone_id, 'tags' => [],
        ];
        $this->actingAs($org)->post('/eventos', $data)->assertRedirect('/eventos');
        $nuevo = Event::where('code', 'NEW-1')->first();
        $this->assertSame($org->id, $nuevo->organizer_id);
        $this->assertNotEmpty($nuevo->checkin_code);
        // Etiquetas automáticas de categoría y zona
        $this->assertTrue($nuevo->tags()->where('category_id', $ajeno->category_id)->exists());
    }

    public function test_admin_solo_asigna_usuarios_con_rol_organizador(): void
    {
        $base = Event::first();
        $data = fn (int $organizerId, string $code) => [
            'code' => $code, 'title' => 'Evento', 'start_at' => '2026-12-01T10:00', 'end_at' => '2026-12-01T12:00', 'price' => 0,
            'season_id' => $base->season_id, 'category_id' => $base->category_id, 'zone_id' => $base->zone_id,
            'organizer_id' => $organizerId, 'tags' => [],
        ];

        foreach (['maria@fiestasquito.ec', 'admin@fiestasquito.ec'] as $i => $email) {
            $noOrganizer = User::where('email', $email)->first();
            $this->as('admin@fiestasquito.ec')->post('/eventos', $data($noOrganizer->id, "BAD-$i"))->assertSessionHasErrors('organizer_id');
            $this->assertDatabaseMissing('events', ['code' => "BAD-$i"]);
        }

        $org = User::where('email', 'organizador2@fiestasquito.ec')->first();
        $this->as('admin@fiestasquito.ec')->post('/eventos', $data($org->id, 'OK-1'))->assertSessionHasNoErrors();
        $this->assertSame($org->id, Event::where('code', 'OK-1')->value('organizer_id'));
    }

    // ------------------------------------------------------------ riesgo 5: sugerencias al día

    public function test_cambiar_preferencias_regenera_las_sugerencias(): void
    {
        $maria = User::where('email', 'maria@fiestasquito.ec')->first();
        $season = Season::active();
        $before = $maria->getSuggestions($season)->pluck('event.title')->first();
        $this->assertSame('Feria de comida quiteña', $before);

        // María pasa a interesarse solo por la vida nocturna juvenil.
        $weights = Preference::pluck('id')->mapWithKeys(fn ($id) => [$id => 0])->all();
        foreach (['AMB_JUVENIL', 'HOR_NOCHE'] as $code) {
            $weights[Preference::where('code', $code)->value('id')] = 5;
        }
        $this->actingAs($maria)->put('/preferencias', ['weights' => $weights])->assertRedirect('/preferencias');

        $after = $maria->getSuggestions($season);
        $this->assertNotSame($before, $after->first()->event->title);
        $this->assertStringContainsString('Ambiente juvenil', $after->first()->reason);
    }
}
