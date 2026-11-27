<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del CORE (en azul en el diagrama ER).
 *
 *   recommendations : users × events × seasons  (salida del RecommendationEngine)
 *   benefits        : partners × seasons        (beneficio de un aliado en una temporada)
 *   benefit_rules   : benefits 1 ── N rules, rule N ── 1 preferences (opcional)
 *   user_benefits   : users × benefits          (salida del BenefitEvaluator)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->decimal('score', 5, 4);                    // 0.0000 – 1.0000
            // Componentes del puntaje (se guardan para justificar la sugerencia).
            $table->decimal('preference_affinity', 5, 4)->default(0);
            $table->decimal('history_affinity', 5, 4)->default(0);
            $table->decimal('popularity', 5, 4)->default(0);
            $table->string('reason', 200);
            $table->timestamp('generated_at');
            $table->timestamp('discarded_at')->nullable();     // el asistente la descartó
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->unique(['user_id', 'event_id']);
            $table->index(['user_id', 'season_id']);
        });

        Schema::create('benefits', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('description', 200)->nullable();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
        });

        // Una regla exige un peso mínimo en una preferencia y/o un mínimo de
        // check-ins en la temporada. Ambas condiciones son opcionales por separado
        // (p. ej. "3 check-ins o más" no exige preferencia).
        Schema::create('benefit_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('min_weight')->nullable();   // 1 a 5
            $table->unsignedInteger('min_checkins')->default(0);
            $table->foreignId('benefit_id')->constrained('benefits')->cascadeOnDelete();
            $table->foreignId('preference_id')->nullable()->constrained('preferences')->restrictOnDelete();
        });

        Schema::create('user_benefits', function (Blueprint $table) {
            $table->id();
            $table->enum('status', ['DISPONIBLE', 'CANJEADO', 'VENCIDO'])->default('DISPONIBLE');
            $table->timestamp('granted_at');
            $table->timestamp('redeemed_at')->nullable();
            $table->string('redeem_code', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('benefit_id')->constrained('benefits')->cascadeOnDelete();
            $table->unique(['user_id', 'benefit_id']);         // un beneficio por usuario
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_benefits');
        Schema::dropIfExists('benefit_rules');
        Schema::dropIfExists('benefits');
        Schema::dropIfExists('recommendations');
    }
};
