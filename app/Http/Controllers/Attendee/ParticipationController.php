<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\AgendaItem;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\EventRating;
use App\Services\Core\BenefitEvaluator;
use App\Services\Core\RecommendationEngine;
use Illuminate\Http\Request;

/** Agenda, check-in y calificación: alimentan el historial que usa el Core. */
class ParticipationController extends Controller
{
    public function schedule(Request $request, Event $event)
    {
        if ($event->isFinished()) {
            return back()->with('error', 'Este evento ya terminó; no se puede agendar.');
        }

        AgendaItem::firstOrCreate(['user_id' => $request->user()->id, 'event_id' => $event->id], ['created_at' => now()]);

        return back()->with('success', "«{$event->title}» se agregó a tu agenda.");
    }

    public function unschedule(Request $request, Event $event)
    {
        AgendaItem::where('user_id', $request->user()->id)->where('event_id', $event->id)->delete();

        return back()->with('success', "«{$event->title}» se quitó de tu agenda.");
    }

    /**
     * Registrar asistencia. Según el diagrama de actividades, después del
     * check-in el sistema evalúa las reglas de beneficios de la temporada.
     *
     * Para que el check-in refleje una asistencia real:
     *  - solo se acepta mientras el evento ocurre (desde 1 h antes del inicio hasta el fin);
     *  - el asistente debe ingresar el código que el organizador muestra en el lugar.
     */
    public function checkin(Request $request, Event $event, BenefitEvaluator $evaluator, RecommendationEngine $engine)
    {
        $code = trim((string) $request->input('code'));
        $user = $request->user();

        if (Checkin::where('user_id', $user->id)->where('event_id', $event->id)->exists()) {
            return back()->with('error', 'Ya registraste tu asistencia a este evento.');
        }

        if (! $event->isCheckinOpen()) {
            $opens = $event->start_at->copy()->subMinutes(Event::CHECKIN_EARLY_MINUTES);

            return back()->with('error', now()->lessThan($opens)
                ? 'El check-in se habilita desde '.$opens->format('d/m/Y H:i').'.'
                : 'El evento ya terminó; el check-in está cerrado.');
        }

        if ($code === '') {
            return back()->with('error', 'Ingresa el código de check-in que se muestra en el evento.');
        }

        if (! $event->checkinCodeMatches($code)) {
            return back()->with('error', 'El código de check-in no es correcto.');
        }

        Checkin::firstOrCreate(['user_id' => $user->id, 'event_id' => $event->id], ['checked_at' => now()]);
        AgendaItem::where('user_id', $user->id)->where('event_id', $event->id)->delete();

        $granted = $evaluator->evaluate($user, $event->season);
        // El historial cambió: las sugerencias guardadas se recalculan.
        $engine->refresh($user);

        $msg = "Check-in registrado en «{$event->title}».";
        if ($granted->isNotEmpty()) {
            $names = $granted->map(fn ($ub) => $ub->benefit->name)->implode(', ');
            $msg .= " ¡Obtuviste un beneficio: {$names}!";
        }

        return back()->with('success', $msg);
    }

    public function rate(Request $request, Event $event)
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5']]);
        $user = $request->user();

        if (! Checkin::where('user_id', $user->id)->where('event_id', $event->id)->exists()) {
            return back()->with('error', 'Solo puedes calificar eventos a los que asististe.');
        }

        EventRating::updateOrCreate(
            ['user_id' => $user->id, 'event_id' => $event->id],
            ['rating' => $data['rating'], 'created_at' => now()],
        );

        return back()->with('success', 'Gracias por calificar el evento.');
    }
}
