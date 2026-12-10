import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Stars } from '@/Components/ui';

/**
 * Acciones del asistente sobre un evento: agendar, check-in y calificar.
 * El check-in solo se habilita mientras el evento ocurre y exige el código
 * que el organizador muestra en el lugar.
 */
export default function EventActions({ event }) {
    const opts = { preserveScroll: true };
    const [asking, setAsking] = useState(false);
    const [code, setCode] = useState('');

    if (event.checked_in) {
        return (
            <div className="flex flex-col items-end gap-1">
                <Badge color="green">Asististe</Badge>
                <Stars value={event.my_rating} onRate={(rating) => router.post(`/eventos/${event.id}/calificar`, { rating }, opts)} />
                {!event.my_rating && <span className="text-[11px] text-slate-400">Califica el evento</span>}
            </div>
        );
    }

    if (event.finished) {
        return <Badge color="gray">Finalizado</Badge>;
    }

    const submit = (e) => {
        e.preventDefault();
        router.post(`/eventos/${event.id}/checkin`, { code }, { ...opts, onSuccess: () => { setAsking(false); setCode(''); } });
    };

    return (
        <div className="flex flex-col items-end gap-1.5">
            <div className="flex flex-wrap justify-end gap-1.5">
                {event.in_agenda ? (
                    <Button size="sm" variant="ghost" onClick={() => router.delete(`/eventos/${event.id}/agendar`, opts)}>✓ Agendado</Button>
                ) : (
                    <Button size="sm" variant="outline" onClick={() => router.post(`/eventos/${event.id}/agendar`, {}, opts)}>Agendar</Button>
                )}
                {event.checkin_open && !asking && (
                    <Button size="sm" variant="success" onClick={() => setAsking(true)}>Check-in</Button>
                )}
            </div>
            {event.checkin_open && asking && (
                <form onSubmit={submit} className="flex items-center gap-1.5">
                    <input
                        autoFocus
                        value={code}
                        onChange={(e) => setCode(e.target.value.toUpperCase())}
                        maxLength={6}
                        placeholder="Código"
                        aria-label="Código de check-in del evento"
                        className="w-24 rounded-md border border-slate-300 px-2 py-1 font-mono text-xs uppercase tracking-widest focus:border-brand-500 focus:outline-none"
                    />
                    <Button size="sm" variant="success" type="submit" disabled={code.trim().length === 0}>Confirmar</Button>
                    <Button size="sm" variant="ghost" type="button" onClick={() => setAsking(false)}>✕</Button>
                </form>
            )}
            {!event.checkin_open && (
                <span className="text-[11px] text-slate-400">Check-in desde {event.checkin_opens_at}</span>
            )}
        </div>
    );
}
