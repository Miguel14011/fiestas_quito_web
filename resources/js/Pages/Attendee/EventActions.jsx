import { router } from '@inertiajs/react';
import { Badge, Button, Stars } from '@/Components/ui';

/** Acciones del asistente sobre un evento: agendar, check-in y calificar. */
export default function EventActions({ event }) {
    const opts = { preserveScroll: true };
    if (event.checked_in) {
        return (
            <div className="flex flex-col items-end gap-1">
                <Badge color="green">Asististe</Badge>
                <Stars value={event.my_rating} onRate={(rating) => router.post(`/eventos/${event.id}/calificar`, { rating }, opts)} />
                {!event.my_rating && <span className="text-[11px] text-slate-400">Califica el evento</span>}
            </div>
        );
    }
    return (
        <div className="flex flex-wrap justify-end gap-1.5">
            {event.in_agenda ? (
                <Button size="sm" variant="ghost" onClick={() => router.delete(`/eventos/${event.id}/agendar`, opts)}>✓ Agendado</Button>
            ) : (
                <Button size="sm" variant="outline" onClick={() => router.post(`/eventos/${event.id}/agendar`, {}, opts)}>Agendar</Button>
            )}
            <Button size="sm" variant="success" onClick={() => router.post(`/eventos/${event.id}/checkin`, {}, opts)}>Check-in</Button>
        </div>
    );
}
