<?php

use App\Services\Core\BenefitEvaluator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Pasa a VENCIDO los beneficios DISPONIBLES de las temporadas que terminaron.
Artisan::command('benefits:expire', function (BenefitEvaluator $evaluator) {
    $this->info("Beneficios vencidos: {$evaluator->expireEndedSeasons()}");
})->purpose('Vence los beneficios no canjeados de temporadas finalizadas');

Schedule::command('benefits:expire')->dailyAt('00:05');
