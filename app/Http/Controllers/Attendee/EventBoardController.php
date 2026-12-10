<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Season;
use App\Models\Zone;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Cartelera de eventos de la temporada activa con filtros por categoría y zona. */
class EventBoardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $season = Season::active();
        $filters = $request->only('category', 'zone');

        $events = $season
            ? Event::where('season_id', $season->id)
                ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category_id', (int) $c))
                ->when($filters['zone'] ?? null, fn ($q, $z) => $q->where('zone_id', (int) $z))
                ->with(['category', 'zone', 'tags'])
                ->withCount('checkins')
                ->withAvg('ratings', 'rating')
                ->orderBy('start_at')->get()
            : collect();

        $agenda = $user->agendaItems()->pluck('event_id')->all();
        $checkins = $user->checkins()->pluck('event_id')->all();
        $ratings = $user->ratings()->pluck('rating', 'event_id')->all();

        return Inertia::render('Attendee/EventBoard', [
            'season' => $season?->label(),
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'zones' => Zone::orderBy('name')->get(['id', 'name']),
            'events' => $events->map(fn (Event $e) => EventPresenter::row($e, $agenda, $checkins, $ratings)),
        ]);
    }
}
