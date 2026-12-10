<?php

use App\Models\User;
use App\Services\Core\BenefitEvaluator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Pasa a VENCIDO los beneficios DISPONIBLES de las temporadas que terminaron.
Artisan::command('benefits:expire', function (BenefitEvaluator $evaluator) {
    $this->info("Beneficios vencidos: {$evaluator->expireEndedSeasons()}");
})->purpose('Vence los beneficios no canjeados de temporadas finalizadas');

Schedule::command('benefits:expire')->dailyAt('00:05');

// Despliegue: siembra los datos de demostración solo si la base está vacía
// (primer arranque), para no borrar datos reales en los siguientes deploys.
Artisan::command('app:seed-if-empty', function () {
    if (User::query()->exists()) {
        $this->info('La base ya tiene datos: no se siembra.');

        return;
    }
    $this->call('db:seed', ['--force' => true]);
})->purpose('Ejecuta el seeder de demostración solo si no hay usuarios');
