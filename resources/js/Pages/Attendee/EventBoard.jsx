import { router } from '@inertiajs/react';
import Layout from '@/Components/Layout';
import { Card, inputClass } from '@/Components/ui';
import EventActions from './EventActions';

/** Cartelera de la temporada activa, filtrable por categoría y zona. */
export default function EventBoard({ season, filters, categories, zones, events }) {
    const filter = (key, value) => router.get('/cartelera', { ...filters, [key]: value || undefined }, { preserveState: true, replace: true });

    return (
        <Layout title="Cartelera">
            <Card title="Cartelera de eventos" subtitle={season ? `Temporada activa: ${season}` : 'No hay una temporada activa en este momento.'}>
                <div className="mb-5 grid gap-3 sm:grid-cols-2">
                    <select className={inputClass} value={filters.category ?? ''} onChange={(e) => filter('category', e.target.value)}>
                        <option value="">Todas las categorías</option>
                        {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                    </select>
                    <select className={inputClass} value={filters.zone ?? ''} onChange={(e) => filter('zone', e.target.value)}>
                        <option value="">Todas las zonas</option>
                        {zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
                    </select>
                </div>

                <div className="grid gap-3">
                    {events.length === 0 && <p className="py-8 text-center text-sm text-slate-400">No hay eventos con esos filtros.</p>}
                    {events.map((e) => (
                        <article key={e.id} className="flex flex-wrap items-center gap-4 rounded-lg border border-slate-200 p-4 hover:border-brand-100">
                            <div className="min-w-56 flex-1">
                                <h3 className="font-semibold">{e.title}</h3>
                                <p className="text-xs text-slate-500">
                                    {e.start_at} · {e.category} · {e.zone} · {e.price > 0 ? `$${e.price.toFixed(2)}` : 'Gratis'}
                                </p>
                                <div className="mt-2 flex flex-wrap gap-1">
                                    {e.tags.map((t) => <span key={t} className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">{t}</span>)}
                                </div>
                            </div>
                            <div className="text-right text-xs text-slate-500">
                                <div>{e.checkins_count} check-ins</div>
                                <div>{e.avg_rating ? `★ ${e.avg_rating}` : 'Sin calificaciones'}</div>
                            </div>
                            <EventActions event={e} />
                        </article>
                    ))}
                </div>
            </Card>
        </Layout>
    );
}
