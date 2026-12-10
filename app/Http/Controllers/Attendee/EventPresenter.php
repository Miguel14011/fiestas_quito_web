<?php

namespace App\Http\Controllers\Attendee;

use App\Models\Event;

/** Formato común de un evento para las vistas del asistente. */
final class EventPresenter
{
    /**
     * @param  int[]  $agenda  ids de eventos agendados por el usuario
     * @param  int[]  $checkins  ids de eventos con check-in del usuario
     * @param  array<int,int>  $ratings  event_id => calificación del usuario
     */
    public static function row(Event $e, array $agenda = [], array $checkins = [], array $ratings = []): array
    {
        return [
            'id' => $e->id,
            'title' => $e->title,
            'description' => $e->description,
            'category' => $e->category?->name,
            'zone' => $e->zone?->name,
            'start_at' => $e->start_at->format('d/m/Y H:i'),
            'price' => (float) $e->price,
            'tags' => $e->relationLoaded('tags') ? $e->tags->pluck('name') : [],
            'checkins_count' => $e->checkins_count ?? null,
            'avg_rating' => isset($e->ratings_avg_rating) ? round((float) $e->ratings_avg_rating, 1) : null,
            'in_agenda' => in_array($e->id, $agenda),
            'checked_in' => in_array($e->id, $checkins),
            'my_rating' => $ratings[$e->id] ?? null,
            'finished' => $e->isFinished(),
            'checkin_open' => $e->isCheckinOpen(),
            'checkin_opens_at' => $e->start_at->copy()->subMinutes(Event::CHECKIN_EARLY_MINUTES)->format('d/m/Y H:i'),
        ];
    }
}
