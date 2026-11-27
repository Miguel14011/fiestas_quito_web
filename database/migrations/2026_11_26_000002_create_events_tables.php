<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Oferta de eventos e información personal del asistente.
 *
 *   seasons / categories / zones / users(organizador) 1 ── N events
 *   events N ── M preferences            (event_preferences = etiquetas del evento)
 *   users  N ── M preferences + weight   (user_preferences  = preferencias declaradas)
 *   users  N ── M events                 (agenda_items, checkins, event_ratings)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('title', 100);
            $table->text('description')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->decimal('price', 8, 2)->default(0);
            $table->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->restrictOnDelete();
            $table->foreignId('organizer_id')->constrained('users')->restrictOnDelete();
            $table->index(['season_id', 'category_id']);
        });

        Schema::create('event_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('preference_id')->constrained('preferences')->cascadeOnDelete();
            $table->unique(['event_id', 'preference_id']);
        });

        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weight');            // 1 a 5
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('preference_id')->constrained('preferences')->cascadeOnDelete();
            $table->unique(['user_id', 'preference_id']);
        });

        Schema::create('agenda_items', function (Blueprint $table) {
            $table->id();
            $table->timestamp('created_at')->useCurrent();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->unique(['user_id', 'event_id']);
        });

        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->timestamp('checked_at')->useCurrent();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->unique(['user_id', 'event_id']);       // un check-in por evento
        });

        Schema::create('event_ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('rating');            // 1 a 5
            $table->timestamp('created_at')->useCurrent();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->unique(['user_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_ratings');
        Schema::dropIfExists('checkins');
        Schema::dropIfExists('agenda_items');
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('event_preferences');
        Schema::dropIfExists('events');
    }
};
