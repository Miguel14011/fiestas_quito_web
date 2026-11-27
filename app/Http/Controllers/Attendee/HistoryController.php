<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Historial: agenda + asistencias (check-ins) + calificaciones. */
class HistoryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $agenda = $user->agendaItems()->pluck('event_id')->all();
        $checkins = $user->checkins()->get()->keyBy('event_id');
        $ratings = $user->ratings()->pluck('rating', 'event_id')->all();

        $load = fn (array $ids) => Event::whereIn('id', $ids)->with(['category', 'zone', 'season'])->orderByDesc('start_at')->get();

        return Inertia::render('Attendee/History', [
            'agenda' => $load($agenda)->map(fn ($e) => EventPresenter::row($e, $agenda) + ['season' => $e->season->name]),
            'attended' => $load($checkins->keys()->all())->map(fn ($e) => EventPresenter::row($e, [], $checkins->keys()->all(), $ratings) + [
                'season' => $e->season->name,
                'checked_at' => $checkins[$e->id]->checked_at->format('d/m/Y H:i'),
            ]),
        ]);
    }
}
