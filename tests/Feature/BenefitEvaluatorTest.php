<?php

namespace Tests\Feature;

use App\Enums\BenefitStatus;
use App\Models\Benefit;
use App\Models\Partner;
use App\Models\Season;
use App\Models\UserBenefit;
use App\Services\Core\BenefitEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitEvaluatorTest extends TestCase
{
    use CoreFixtures, RefreshDatabase;

    private BenefitEvaluator $evaluator;
    private Partner $partner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCore();
        $this->evaluator = new BenefitEvaluator;
        $this->partner = Partner::create(['code' => 'P', 'name' => 'Aliado']);
    }

    private function benefit(array $rules, ?Season $season = null): Benefit
    {
        static $n = 0;
        $b = Benefit::create(['code' => 'B'.(++$n), 'name' => "Beneficio $n", 'partner_id' => $this->partner->id, 'season_id' => ($season ?? $this->season)->id]);
        foreach ($rules as [$pref, $minWeight, $minCheckins]) {
            $b->rules()->create(['preference_id' => $pref ? $this->pref[$pref]->id : null, 'min_weight' => $minWeight, 'min_checkins' => $minCheckins]);
        }

        return $b;
    }

    public function test_regla_de_preferencia_con_peso_minimo(): void
    {
        $b = $this->benefit([['GASTRO', 4, 0]]);
        $low = $this->makeUser(weights: ['GASTRO' => 3]);
        $high = $this->makeUser(weights: ['GASTRO' => 4]);

        $this->assertCount(0, $this->evaluator->evaluate($low, $this->season));
        $granted = $this->evaluator->evaluate($high, $this->season);
        $this->assertCount(1, $granted);
        $this->assertSame($b->id, $granted->first()->benefit_id);
        $this->assertSame(BenefitStatus::DISPONIBLE, $granted->first()->status);
    }

    public function test_preferencia_y_checkins_deben_cumplirse_todas(): void
    {
        // "Preferencia música con peso 5 y 2 check-ins"
        $this->benefit([['MUSICA', 5, 2]]);
        $user = $this->makeUser(weights: ['MUSICA' => 5]);

        $this->attend($user, $this->makeEvent('MUSICA'));
        $this->assertCount(0, $this->evaluator->evaluate($user, $this->season));

        $this->attend($user, $this->makeEvent('GASTRO'));
        $this->assertCount(1, $this->evaluator->evaluate($user, $this->season));

        // No se otorga dos veces.
        $this->assertCount(0, $this->evaluator->evaluate($user, $this->season));
        $this->assertSame(1, UserBenefit::count());
    }

    public function test_solo_cuenta_checkins_de_la_temporada(): void
    {
        $other = Season::create(['code' => 'O', 'name' => 'Otra', 'start_date' => now()->subMonth(), 'end_date' => now()->subDays(10)]);
        $this->benefit([[null, null, 2]]);
        $user = $this->makeUser();
        $this->attend($user, $this->makeEvent('GASTRO', season: $other));
        $this->attend($user, $this->makeEvent('GASTRO'));

        $this->assertSame(1, $user->countCheckins($this->season));
        $this->assertCount(0, $this->evaluator->evaluate($user, $this->season));
    }

    public function test_canje_y_vencimiento(): void
    {
        $this->benefit([['FAMILIAR', 1, 0]]);
        $user = $this->makeUser(weights: ['FAMILIAR' => 5]);
        $ub = $this->evaluator->evaluate($user, $this->season)->first();

        $ub->redeem();
        $this->assertSame(BenefitStatus::CANJEADO, $ub->fresh()->status);
        $this->assertNotNull($ub->fresh()->redeemed_at);

        // Otro beneficio no canjeado vence cuando termina la temporada.
        $this->benefit([['FAMILIAR', 1, 0]]);
        $pending = $this->evaluator->evaluate($user, $this->season)->first();
        $this->assertSame(0, $this->evaluator->expireBenefits($this->season));   // aún activa
        $this->assertSame(1, $this->evaluator->expireBenefits($this->season, now()->addDays(6)));
        $this->assertSame(BenefitStatus::VENCIDO, $pending->fresh()->status);
        $this->assertSame(BenefitStatus::CANJEADO, $ub->fresh()->status);     // el canjeado no cambia
    }

    public function test_beneficio_sin_reglas_no_se_otorga(): void
    {
        $this->benefit([]);
        $this->assertCount(0, $this->evaluator->evaluate($this->makeUser(weights: ['GASTRO' => 5]), $this->season));
    }
}
