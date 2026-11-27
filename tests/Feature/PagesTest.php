<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Season;
use App\Models\User;
use App\Models\UserBenefit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Recorre todas las páginas con los datos del seeder y prueba el flujo del Core vía HTTP. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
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

        $this->as('organizador@fiestasquito.ec')->get('/eventos')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Catalog')->where('title', 'Mis eventos'));

        foreach (['usuarios', 'temporadas', 'categorias', 'zonas', 'preferencias', 'aliados', 'beneficios', 'reporte'] as $u) {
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

    public function test_checkin_otorga_beneficio_y_canje(): void
    {
        $season = Season::active();
        $user = User::where('email', 'nuevo@fiestasquito.ec')->first();
        $events = Event::where('season_id', $season->id)->take(3)->get();

        // "Descuento en transporte": 3 check-ins o más en la temporada
        foreach ($events as $e) {
            $this->actingAs($user)->post("/eventos/{$e->id}/checkin")->assertRedirect();
        }
        $ub = UserBenefit::where('user_id', $user->id)->whereHas('benefit', fn ($q) => $q->where('code', 'B-TRANSP'))->first();
        $this->assertNotNull($ub);

        $this->actingAs($user)->post("/beneficios/{$ub->id}/canjear")->assertRedirect();
        $this->assertSame('CANJEADO', $ub->fresh()->status->value);

        // Calificar requiere check-in
        $this->actingAs($user)->post("/eventos/{$events[0]->id}/calificar", ['rating' => 5])->assertSessionHas('success');
    }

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
        // Etiquetas automáticas de categoría y zona
        $this->assertTrue($nuevo->tags()->where('category_id', $ajeno->category_id)->exists());
    }
}
