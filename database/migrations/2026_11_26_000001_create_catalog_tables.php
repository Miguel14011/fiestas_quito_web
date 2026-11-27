<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo "Eventos y temporadas" (catálogos) + catálogo de preferencias.
 *
 *   zones 1 ── N partners
 *   categories 1 ── N preferences (opcional)
 *   zones 1 ── N preferences (opcional)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 50);
            $table->string('description', 200)->nullable();
            $table->date('start_date');
            $table->date('end_date');
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 50);
            $table->string('description', 200)->nullable();
        });

        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 50);
            $table->string('description', 200)->nullable();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('description', 200)->nullable();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
        });

        // Catálogo de preferencias. Una preferencia de tipo CATEGORIA apunta a una
        // categoría y una de tipo ZONA apunta a una zona; las demás (PRESUPUESTO,
        // HORARIO, AMBIENTE) son etiquetas libres que el organizador asigna al evento.
        Schema::create('preferences', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 50);
            $table->enum('type', ['CATEGORIA', 'ZONA', 'PRESUPUESTO', 'HORARIO', 'AMBIENTE']);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preferences');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('zones');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('seasons');
    }
};
