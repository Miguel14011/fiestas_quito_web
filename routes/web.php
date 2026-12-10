<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Attendee;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- autenticación
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/registro', [AuthController::class, 'showRegister']);
    Route::post('/registro', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/', [AuthController::class, 'home']);

    // ------------------------------------------------------------ asistente
    Route::middleware('role:ASISTENTE')->group(function () {
        Route::get('/cartelera', [Attendee\EventBoardController::class, 'index']);

        Route::get('/preferencias', [Attendee\PreferenceController::class, 'index']);
        Route::put('/preferencias', [Attendee\PreferenceController::class, 'update']);

        // Core: motor de sugerencias
        Route::get('/sugerencias', [Attendee\SuggestionController::class, 'index']);
        Route::post('/sugerencias/generar', [Attendee\SuggestionController::class, 'generate']);
        Route::post('/sugerencias/{recommendation}/descartar', [Attendee\SuggestionController::class, 'discard']);

        Route::post('/eventos/{event}/agendar', [Attendee\ParticipationController::class, 'schedule']);
        Route::delete('/eventos/{event}/agendar', [Attendee\ParticipationController::class, 'unschedule']);
        // Límite de intentos: evita adivinar el código de check-in por fuerza bruta.
        Route::post('/eventos/{event}/checkin', [Attendee\ParticipationController::class, 'checkin'])->middleware('throttle:10,1');
        Route::post('/eventos/{event}/calificar', [Attendee\ParticipationController::class, 'rate']);

        Route::get('/historial', [Attendee\HistoryController::class, 'index']);

        // Core: beneficios
        Route::get('/beneficios', [Attendee\BenefitController::class, 'index']);
    });

    // ------------------------------------------------------------ organizador y administrador
    Route::middleware('role:ADMIN,ORGANIZADOR')->group(function () {
        Route::get('/eventos', [EventController::class, 'index']);
        Route::post('/eventos', [EventController::class, 'store']);
        Route::put('/eventos/{id}', [EventController::class, 'update'])->whereNumber('id');
        Route::delete('/eventos/{id}', [EventController::class, 'destroy'])->whereNumber('id');
    });

    // ------------------------------------------------------------ administrador
    Route::middleware('role:ADMIN')->prefix('admin')->group(function () {
        $catalogs = [
            'usuarios' => Admin\UserController::class,
            'temporadas' => Admin\SeasonController::class,
            'categorias' => Admin\CategoryController::class,
            'zonas' => Admin\ZoneController::class,
            'preferencias' => Admin\PreferenceController::class,
            'aliados' => Admin\PartnerController::class,
        ];
        foreach ($catalogs as $uri => $controller) {
            Route::get("/$uri", [$controller, 'index']);
            Route::post("/$uri", [$controller, 'store']);
            Route::put("/$uri/{id}", [$controller, 'update'])->whereNumber('id');
            Route::delete("/$uri/{id}", [$controller, 'destroy'])->whereNumber('id');
        }

        Route::get('/beneficios', [Admin\BenefitController::class, 'index']);
        Route::post('/beneficios', [Admin\BenefitController::class, 'store']);
        Route::put('/beneficios/{benefit}', [Admin\BenefitController::class, 'update']);
        Route::delete('/beneficios/{benefit}', [Admin\BenefitController::class, 'destroy']);

        Route::get('/reporte', [Admin\ReportController::class, 'index']);

        // Canje de beneficios: solo el administrador lo confirma con el código del asistente.
        Route::get('/canjes', [Admin\RedemptionController::class, 'index']);
        Route::post('/canjes/{userBenefit}', [Admin\RedemptionController::class, 'redeem']);
    });
});
