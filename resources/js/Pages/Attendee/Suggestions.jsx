import { Link, router } from '@inertiajs/react';
import { Fragment, useState } from 'react';
import Layout from '@/Components/Layout';
import { Button, Card, ScoreBar, Stat, Table, inputClass } from '@/Components/ui';

/** Figura 2 · Sugerencias para ti (salida del RecommendationEngine). */
export default function Suggestions({ seasons, season, suggestions, stats, weights, hasPreferences, generatedAt }) {
    const [open, setOpen] = useState(null);
    const [busy, setBusy] = useState(false);
    const opts = { preserveScroll: true };

    const regenerate = () => router.post('/sugerencias/generar', { season_id: season.id }, { ...opts, onStart: () => setBusy(true), onFinish: () => setBusy(false) });

    return (
        <Layout title="Sugerencias">
            <Card title="Sugerencias para ti">
                <div className="mb-5 flex flex-wrap items-end gap-3">
                    <label className="block min-w-72 flex-1 sm:flex-none">
                        <span className="mb-1 block text-xs text-slate-500">Temporada</span>
                        <select className={inputClass} value={season?.id ?? ''} onChange={(e) => router.get('/sugerencias', { season: e.target.value })}>
                            {seasons.map((s) => <option key={s.id} value={s.id}>{s.label}{s.active ? ' · activa' : ''}</option>)}
                        </select>
                    </label>
                    <Button className="ml-auto" onClick={regenerate} disabled={!season || busy}>{busy ? 'Calculando…' : 'Actualizar'}</Button>
                </div>

                <div className="mb-6 grid gap-3 sm:grid-cols-3">
                    <Stat label="Eventos sugeridos" value={stats.suggested} />
                    <Stat label="Check-ins en la temporada" value={stats.checkins} />
                    <Stat label="Beneficios disponibles" value={stats.benefits} />
                </div>

                {!hasPreferences && (
                    <div className="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                        Aún no registras preferencias, así que el motor solo usa tu historial y la popularidad.{' '}
                        <Link href="/preferencias" className="font-semibold underline">Registrar preferencias</Link>
                    </div>
                )}

                <Table
                    head={['Evento', 'Categoría', 'Zona', { label: 'Puntaje', right: true }, 'Motivo', '']}
                    empty={suggestions.length === 0 ? 'No hay sugerencias para esta temporada. Registra preferencias o pulsa «Actualizar».' : null}
                >
                    {suggestions.map((s) => (
                        <Fragment key={s.id}>
                            <tr className="align-top">
                                <td className="px-3 py-3">
                                    <div className="font-medium">{s.title}</div>
                                    <div className="text-xs text-slate-400">{s.start_at}</div>
                                </td>
                                <td className="px-3 py-3">{s.category}</td>
                                <td className="px-3 py-3">{s.zone}</td>
                                <td className="px-3 py-3 text-right">
                                    <button onClick={() => setOpen(open === s.id ? null : s.id)} className="font-mono font-semibold text-brand-600 hover:underline" title="Ver cálculo">
                                        {s.score.toFixed(2)}
                                    </button>
                                </td>
                                <td className="max-w-xs px-3 py-3 text-slate-600">{s.reason}</td>
                                <td className="px-3 py-3">
                                    <div className="flex justify-end gap-1.5">
                                        {s.in_agenda ? (
                                            <Button size="sm" variant="ghost" disabled>✓ Agendado</Button>
                                        ) : (
                                            <Button size="sm" variant="outline" onClick={() => router.post(`/eventos/${s.event_id}/agendar`, {}, opts)}>Agendar</Button>
                                        )}
                                        <Button size="sm" variant="ghost" title="Descartar" onClick={() => router.post(`/sugerencias/${s.id}/descartar`, {}, opts)}>✕</Button>
                                    </div>
                                </td>
                            </tr>
                            {open === s.id && (
                                <tr className="bg-brand-50/50">
                                    <td colSpan={6} className="px-3 py-3">
                                        <Breakdown s={s} weights={weights} />
                                    </td>
                                </tr>
                            )}
                        </Fragment>
                    ))}
                </Table>
                {generatedAt && <p className="mt-3 text-xs text-slate-400">Generadas el {generatedAt}. Pulsa el puntaje para ver su cálculo.</p>}
            </Card>
        </Layout>
    );
}

function Breakdown({ s, weights }) {
    const parts = [
        ['Afinidad por preferencias', s.preference_affinity, weights.preference, 'bg-brand-500'],
        ['Afinidad por historial', s.history_affinity, weights.history, 'bg-emerald-500'],
        ['Popularidad', s.popularity, weights.popularity, 'bg-amber-500'],
    ];
    return (
        <div className="grid gap-3 sm:grid-cols-4">
            {parts.map(([label, v, w, color]) => (
                <div key={label}>
                    <div className="flex justify-between text-xs text-slate-600">
                        <span>{label}</span>
                        <span className="font-mono">{v.toFixed(2)}</span>
                    </div>
                    <ScoreBar value={v} color={color} />
                    <div className="mt-1 text-[11px] text-slate-400">× {w} = {(v * w).toFixed(3)}</div>
                </div>
            ))}
            <div className="text-xs text-slate-600">
                <div>Puntaje final</div>
                <div className="font-mono text-lg font-semibold text-slate-800">{s.score.toFixed(4)}</div>
                <div className="text-[11px] text-slate-400">0.5·P + 0.3·H + 0.2·Pop</div>
            </div>
        </div>
    );
}
