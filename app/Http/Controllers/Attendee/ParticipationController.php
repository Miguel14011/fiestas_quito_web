<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\AgendaItem;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\EventRating;
use App\Services\Core\BenefitEvaluator;
use Illuminate\Http\Request;

/** Agenda, check-in y calificación: alimentan el historial que usa el Core. */
class ParticipationController extends Controller
{
    public function schedule(Request $request, Event $event)
    {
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
     */
    public function checkin(Request $request, Event $event, BenefitEvaluator $evaluator)
    {
        $user = $request->user();
        Checkin::firstOrCreate(['user_id' => $user->id, 'event_id' => $event->id], ['checked_at' => now()]);
        AgendaItem::where('user_id', $user->id)->where('event_id', $event->id)->delete();

        $granted = $evaluator->evaluate($user, $event->season);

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
