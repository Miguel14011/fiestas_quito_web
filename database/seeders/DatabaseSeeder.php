<?php

namespace Database\Seeders;

use App\Enums\BenefitStatus;
use App\Models\Benefit;
use App\Models\Category;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\EventRating;
use App\Models\Partner;
use App\Models\Preference;
use App\Models\Role;
use App\Models\Season;
use App\Models\User;
use App\Models\UserBenefit;
use App\Models\Zone;
use App\Services\Core\BenefitEvaluator;
use App\Services\Core\RecommendationEngine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de demostración. Todas las cuentas usan la contraseña "password".
 *
 *   admin@fiestasquito.ec         Administrador
 *   organizador@fiestasquito.ec   Organizador
 *   maria@fiestasquito.ec         Asistente con preferencias e historial (wireframes)
 *   nuevo@fiestasquito.ec         Asistente sin preferencias ni historial
 */
class DatabaseSeeder extends Seeder
{
    private int $year;

    public function run(): void
    {
        mt_srand(2026);
        $this->year = (int) now()->year;

        // ------------------------------------------------------------ roles y usuarios
        $roles = collect([
            ['ADMIN', 'Administrador', 'Administra los recursos del sistema'],
            ['ORGANIZADOR', 'Organizador', 'Publica la oferta de eventos'],
            ['ASISTENTE', 'Asistente', 'Usuario final de la plataforma'],
        ])->mapWithKeys(fn ($r) => [$r[0] => Role::create(['code' => $r[0], 'name' => $r[1], 'description' => $r[2]])]);

        $mkUser = fn (string $email, string $first, string $last, string $role) => User::create([
            'email' => $email, 'first_name' => $first, 'last_name' => $last,
            'password' => 'password', 'birth_date' => Carbon::create(1990 + mt_rand(0, 12), mt_rand(1, 12), mt_rand(1, 28)),
            'role_id' => $roles[$role]->id,
        ]);

        $mkUser('admin@fiestasquito.ec', 'Ana', 'Delgado', 'ADMIN');
        $org1 = $mkUser('organizador@fiestasquito.ec', 'Andrés', 'Paredes', 'ORGANIZADOR');
        $org2 = $mkUser('organizador2@fiestasquito.ec', 'Lucía', 'Andrade', 'ORGANIZADOR');
        $maria = $mkUser('maria@fiestasquito.ec', 'María', 'Guamán', 'ASISTENTE');
        $mkUser('nuevo@fiestasquito.ec', 'Pedro', 'Nuevo', 'ASISTENTE');

        $firsts = ['Carlos', 'Daniela', 'Jorge', 'Gabriela', 'Luis', 'Paola', 'Diego', 'Valeria', 'Santiago', 'Camila', 'Mateo', 'Fernanda', 'Javier', 'Sofía', 'Esteban', 'Karla', 'Andrea', 'Pablo', 'Tatiana', 'Ricardo'];
        $lasts = ['Pazmiño', 'Cevallos', 'Chiriboga', 'Montalvo', 'Salazar', 'Vásconez', 'Andrango', 'Tipán', 'Proaño', 'Cisneros', 'Robalino', 'Quishpe'];
        $attendees = collect(range(1, 30))->map(fn ($i) => $mkUser(
            "asistente{$i}@fiestasquito.ec", $firsts[$i % count($firsts)], $lasts[$i % count($lasts)], 'ASISTENTE'
        ));

        // ------------------------------------------------------------ catálogos
        $zones = collect([
            ['CENTRO', 'Centro Histórico', 'Casco colonial: Plaza Grande, La Ronda, San Francisco'],
            ['CAROLINA', 'La Carolina', 'Parque La Carolina y alrededores'],
            ['MARISCAL', 'La Mariscal', 'Zona de vida nocturna y cultural'],
            ['SUR', 'Sur de Quito', 'Quitumbe, Chillogallo y alrededores'],
            ['NORTE', 'Norte de Quito', 'Bicentenario, Cotocollao y alrededores'],
        ])->mapWithKeys(fn ($z) => [$z[0] => Zone::create(['code' => $z[0], 'name' => $z[1], 'description' => $z[2]])]);

        $cats = collect([
            ['GASTRO', 'Gastronomía', 'Ferias y platos tradicionales'],
            ['MUSICA', 'Música', 'Conciertos y serenatas'],
            ['DESFILES', 'Desfiles y chivas', 'Desfiles, comparsas y chivas'],
            ['CULTURA', 'Cultura y tradición', 'Exposiciones, teatro y tradiciones'],
            ['DEPORTES', 'Deportes y juegos', 'Coches de madera, cuarenta y juegos populares'],
        ])->mapWithKeys(fn ($c) => [$c[0] => Category::create(['code' => $c[0], 'name' => $c[1], 'description' => $c[2]])]);

        // Catálogo de preferencias: las de tipo CATEGORIA y ZONA se enlazan a su categoría/zona.
        $prefs = collect();
        foreach ($cats as $code => $cat) {
            $prefs[$code] = Preference::create(['code' => "CAT_{$code}", 'name' => $cat->name, 'type' => 'CATEGORIA', 'category_id' => $cat->id]);
        }
        foreach (['CENTRO', 'CAROLINA', 'MARISCAL', 'SUR'] as $code) {
            $prefs[$code] = Preference::create(['code' => "ZON_{$code}", 'name' => $zones[$code]->name, 'type' => 'ZONA', 'zone_id' => $zones[$code]->id]);
        }
        $prefs['BAJO'] = Preference::create(['code' => 'PRES_BAJO', 'name' => 'Presupuesto bajo', 'type' => 'PRESUPUESTO']);
        $prefs['NOCHE'] = Preference::create(['code' => 'HOR_NOCHE', 'name' => 'Horario nocturno', 'type' => 'HORARIO']);
        $prefs['DIA'] = Preference::create(['code' => 'HOR_DIA', 'name' => 'Horario diurno', 'type' => 'HORARIO']);
        $prefs['FAMILIAR'] = Preference::create(['code' => 'AMB_FAMILIAR', 'name' => 'Ambiente familiar', 'type' => 'AMBIENTE']);
        $prefs['JUVENIL'] = Preference::create(['code' => 'AMB_JUVENIL', 'name' => 'Ambiente juvenil', 'type' => 'AMBIENTE']);

        // ------------------------------------------------------------ temporadas
        $y = $this->year;
        $seasons = collect([
            ['FINADOS', 'Finados', 'Colada morada, guaguas de pan y tradición', "$y-10-25", "$y-11-03"],
            ['FQUITO', 'Fiestas de Quito', 'Fundación de San Francisco de Quito', "$y-11-20", "$y-12-06"],
            ['NAVIDAD', 'Navidad', 'Pases del Niño, novenas y villancicos', "$y-12-07", "$y-12-25"],
            ['AVIEJO', 'Año Viejo', 'Monigotes, viudas y fin de año', "$y-12-26", "$y-12-31"],
        ])->mapWithKeys(fn ($s) => [$s[0] => Season::create([
            'code' => $s[0].$y, 'name' => $s[1], 'description' => $s[2], 'start_date' => $s[3], 'end_date' => $s[4],
        ])]);

        // ------------------------------------------------------------ eventos
        // [temporada, título, categoría, zona, mes, día, hora, duración h, precio, etiquetas extra, organizador]
        $eventData = [
            ['FINADOS', 'Feria de la colada morada', 'GASTRO', 'CENTRO', 10, 28, 10, 8, 3, ['BAJO', 'FAMILIAR', 'DIA'], 1],
            ['FINADOS', 'Taller de guaguas de pan', 'GASTRO', 'SUR', 10, 30, 9, 4, 5, ['BAJO', 'FAMILIAR', 'DIA'], 2],
            ['FINADOS', 'Recorrido nocturno de leyendas', 'CULTURA', 'CENTRO', 11, 1, 19, 3, 8, ['NOCHE', 'JUVENIL'], 1],
            ['FINADOS', 'Concierto de música andina', 'MUSICA', 'CAROLINA', 11, 1, 18, 4, 0, ['BAJO', 'NOCHE', 'FAMILIAR'], 2],
            ['FINADOS', 'Visita al cementerio de San Diego', 'CULTURA', 'CENTRO', 11, 2, 9, 5, 0, ['BAJO', 'DIA', 'FAMILIAR'], 1],
            ['FINADOS', 'Festival gastronómico del sur', 'GASTRO', 'SUR', 11, 2, 11, 6, 4, ['BAJO', 'FAMILIAR', 'DIA'], 2],

            ['FQUITO', 'Desfile de la confraternidad', 'DESFILES', 'NORTE', 11, 21, 10, 4, 0, ['BAJO', 'FAMILIAR', 'DIA'], 1],
            ['FQUITO', 'Ruta de chivas por La Mariscal', 'DESFILES', 'MARISCAL', 11, 22, 20, 4, 10, ['NOCHE', 'JUVENIL'], 2],
            ['FQUITO', 'Feria de comida quiteña', 'GASTRO', 'CENTRO', 11, 23, 11, 8, 5, ['BAJO', 'FAMILIAR', 'DIA'], 1],
            ['FQUITO', 'Campeonato de coches de madera', 'DEPORTES', 'CENTRO', 11, 24, 9, 5, 0, ['BAJO', 'FAMILIAR', 'DIA'], 2],
            ['FQUITO', 'Serenata quiteña en La Ronda', 'MUSICA', 'CENTRO', 11, 25, 19, 3, 0, ['BAJO', 'NOCHE'], 1],
            ['FQUITO', 'Torneo de cuarenta', 'DEPORTES', 'SUR', 11, 27, 15, 4, 2, ['BAJO', 'DIA'], 2],
            ['FQUITO', 'Feria de colada morada y canelazo', 'GASTRO', 'CENTRO', 11, 28, 16, 6, 4, ['BAJO', 'FAMILIAR'], 1],
            ['FQUITO', 'Desfile de chivas', 'DESFILES', 'CAROLINA', 11, 29, 18, 4, 0, ['NOCHE', 'JUVENIL'], 2],
            ['FQUITO', 'Concierto en la Plaza Grande', 'MUSICA', 'CENTRO', 11, 30, 19, 4, 0, ['BAJO', 'NOCHE', 'FAMILIAR'], 1],
            ['FQUITO', 'Exposición "Quito de antaño"', 'CULTURA', 'CENTRO', 12, 1, 10, 8, 3, ['BAJO', 'DIA', 'FAMILIAR'], 2],
            ['FQUITO', 'Festival de rock quiteño', 'MUSICA', 'CAROLINA', 12, 2, 16, 8, 15, ['NOCHE', 'JUVENIL'], 1],
            ['FQUITO', 'Feria del hornado y fritada', 'GASTRO', 'SUR', 12, 3, 11, 7, 6, ['FAMILIAR', 'DIA'], 2],
            ['FQUITO', 'Gran desfile de la Fundación', 'DESFILES', 'CENTRO', 12, 5, 9, 5, 0, ['BAJO', 'FAMILIAR', 'DIA'], 1],
            ['FQUITO', 'Verbena quiteña', 'MUSICA', 'MARISCAL', 12, 5, 20, 5, 12, ['NOCHE', 'JUVENIL'], 2],

            ['NAVIDAD', 'Pase del Niño', 'DESFILES', 'CENTRO', 12, 20, 10, 4, 0, ['BAJO', 'FAMILIAR', 'DIA'], 1],
            ['NAVIDAD', 'Concierto de villancicos', 'MUSICA', 'CAROLINA', 12, 18, 18, 3, 0, ['BAJO', 'FAMILIAR', 'NOCHE'], 2],
            ['NAVIDAD', 'Feria navideña de dulces', 'GASTRO', 'NORTE', 12, 15, 10, 8, 3, ['BAJO', 'FAMILIAR', 'DIA'], 1],
            ['NAVIDAD', 'Pesebres de La Ronda', 'CULTURA', 'CENTRO', 12, 12, 17, 5, 0, ['BAJO', 'FAMILIAR'], 2],

            ['AVIEJO', 'Concurso de monigotes', 'CULTURA', 'SUR', 12, 29, 10, 8, 0, ['BAJO', 'FAMILIAR', 'DIA'], 1],
            ['AVIEJO', 'Fiesta de fin de año', 'MUSICA', 'MARISCAL', 12, 31, 21, 5, 20, ['NOCHE', 'JUVENIL'], 2],
        ];

        $events = collect();
        foreach ($eventData as $i => [$season, $title, $cat, $zone, $m, $d, $h, $dur, $price, $extra, $org]) {
            $start = Carbon::create($y, $m, $d, $h);
            $event = Event::create([
                'code' => sprintf('EV-%03d', $i + 1),
                'title' => $title,
                'description' => "{$title}: evento de la temporada {$seasons[$season]->name} en {$zones[$zone]->name}.",
                'start_at' => $start, 'end_at' => $start->copy()->addHours($dur), 'price' => $price,
                'season_id' => $seasons[$season]->id, 'category_id' => $cats[$cat]->id,
                'zone_id' => $zones[$zone]->id, 'organizer_id' => $org === 1 ? $org1->id : $org2->id,
            ]);
            $event->syncTags(collect($extra)->map(fn ($k) => $prefs[$k]->id)->all());
            $events->push($event);
        }

        // ------------------------------------------------------------ aliados y beneficios
        $partners = collect([
            ['PANADERIA', 'Panadería del Barrio', 'Guaguas de pan y colada morada', 'CENTRO'],
            ['TRANSPORTE', 'Cooperativa de transporte', 'Transporte hacia los eventos', 'NORTE'],
            ['CONCIERTOS', 'Sala de conciertos', 'Espacio de música en vivo', 'CAROLINA'],
            ['CAFE', 'Café La Ronda', 'Canelazo y dulces tradicionales', 'CENTRO'],
            ['SUPER', 'Supermercado Familiar', 'Productos navideños', 'NORTE'],
        ])->mapWithKeys(fn ($p) => [$p[0] => Partner::create([
            'code' => $p[0], 'name' => $p[1], 'description' => $p[2], 'zone_id' => $zones[$p[3]]->id,
        ])]);

        // [código, nombre, aliado, temporada, reglas: [[preferencia|null, peso mín|null, check-ins mín]]]
        $benefitData = [
            ['B-COLADA', '2x1 en colada morada y guaguas de pan', 'PANADERIA', 'FINADOS', [['GASTRO', 4, 0]]],
            ['B-TRANSP', 'Descuento en transporte hacia los eventos', 'TRANSPORTE', 'FQUITO', [[null, null, 3]]],
            ['B-CONC', 'Entrada preferente a conciertos', 'CONCIERTOS', 'FQUITO', [['MUSICA', 5, 2]]],
            ['B-CANELAZO', 'Canelazo de cortesía en La Ronda', 'CAFE', 'FQUITO', [['CENTRO', 3, 0], [null, null, 1]]],
            ['B-COMBO', 'Combo navideño familiar', 'SUPER', 'NAVIDAD', [['FAMILIAR', 4, 0]]],
            ['B-MONIGOTE', 'Descuento en monigotes', 'SUPER', 'AVIEJO', [[null, null, 1]]],
        ];
        foreach ($benefitData as [$code, $name, $partner, $season, $rules]) {
            $benefit = Benefit::create([
                'code' => $code, 'name' => $name, 'description' => $name.' — '.$partners[$partner]->name,
                'partner_id' => $partners[$partner]->id, 'season_id' => $seasons[$season]->id,
            ]);
            foreach ($rules as [$pref, $minWeight, $minCheckins]) {
                $benefit->rules()->create([
                    'preference_id' => $pref ? $prefs[$pref]->id : null,
                    'min_weight' => $minWeight, 'min_checkins' => $minCheckins,
                ]);
            }
        }

        // ------------------------------------------------------------ preferencias e historial
        // María (coincide con el wireframe "Mis preferencias").
        foreach (['GASTRO' => 5, 'MUSICA' => 3, 'DESFILES' => 4, 'CENTRO' => 4, 'BAJO' => 2, 'FAMILIAR' => 5] as $k => $w) {
            $maria->userPreferences()->create(['preference_id' => $prefs[$k]->id, 'weight' => $w]);
        }
        $mariaHistory = [
            'Feria de la colada morada' => 5, 'Festival gastronómico del sur' => 4,
            'Visita al cementerio de San Diego' => 4, 'Desfile de la confraternidad' => 5,
            'Serenata quiteña en La Ronda' => 4, 'Campeonato de coches de madera' => null,
        ];
        foreach ($mariaHistory as $title => $rating) {
            $this->attend($maria, $events->firstWhere('title', $title), $rating);
        }

        // Asistentes aleatorios.
        $prefKeys = $prefs->keys()->all();
        foreach ($attendees as $user) {
            shuffle($prefKeys);
            foreach (array_slice($prefKeys, 0, mt_rand(3, 7)) as $k) {
                $user->userPreferences()->create(['preference_id' => $prefs[$k]->id, 'weight' => mt_rand(1, 5)]);
            }
            foreach ($events as $event) {
                if ($event->start_at->isPast() && mt_rand(1, 100) <= 35) {
                    $this->attend($user, $event, mt_rand(1, 100) <= 75 ? mt_rand(2, 5) : null);
                }
            }
        }

        // ------------------------------------------------------------ Core: beneficios y sugerencias
        $evaluator = app(BenefitEvaluator::class);
        foreach ($attendees->push($maria) as $user) {
            foreach ($seasons as $season) {
                // Las temporadas pasadas se evalúan "a su fecha de cierre" para simular el historial.
                $asOf = $season->hasEnded() ? $season->end_date->copy()->setTime(12, 0) : null;
                if ($season->start_date->isPast()) {
                    $evaluator->evaluate($user, $season, $asOf);
                }
            }
        }

        // Algunos beneficios se canjean, el resto de temporadas cerradas vence.
        UserBenefit::where('user_id', '!=', $maria->id)->get()->each(function (UserBenefit $ub) {
            if (mt_rand(1, 100) <= 55) {
                $ub->forceFill(['status' => BenefitStatus::CANJEADO, 'redeemed_at' => $ub->granted_at->copy()->addDay()])->save();
            }
        });
        $evaluator->expireEndedSeasons();

        if ($active = Season::active()) {
            app(RecommendationEngine::class)->generate($maria, $active);
        }
    }

    private function attend(User $user, Event $event, ?int $rating): void
    {
        Checkin::create(['user_id' => $user->id, 'event_id' => $event->id, 'checked_at' => $event->start_at->copy()->addHour()]);
        if ($rating) {
            EventRating::create(['user_id' => $user->id, 'event_id' => $event->id, 'rating' => $rating, 'created_at' => $event->end_at]);
        }
    }
}
