<?php

use App\Models\Event;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Código de check-in por evento: el organizador lo muestra en el lugar y el
 * asistente debe ingresarlo para registrar su asistencia (evita check-ins remotos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('checkin_code', 6)->nullable();
        });

        DB::table('events')->whereNull('checkin_code')->pluck('id')->each(
            fn ($id) => DB::table('events')->where('id', $id)->update(['checkin_code' => Event::newCheckinCode()])
        );
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('checkin_code');
        });
    }
};
