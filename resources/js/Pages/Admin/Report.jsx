import { router } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '@/Components/Layout';
import { Button, Card, Stat, Table, inputClass } from '@/Components/ui';

/** Figura 4 · Reporte de beneficios por temporada y aliado. */
export default function Report({ seasons, season, totals, rows }) {
    const [selected, setSelected] = useState(season?.id ?? '');

    return (
        <Layout title="Reporte de beneficios">
            <Card title="Reporte de beneficios">
                <div className="mb-5 flex flex-wrap items-end gap-3">
                    <label className="block min-w-72">
                        <span className="mb-1 block text-xs text-slate-500">Temporada</span>
                        <select className={inputClass} value={selected} onChange={(e) => setSelected(e.target.value)}>
                            {seasons.map((s) => <option key={s.id} value={s.id}>{s.label}</option>)}
                        </select>
                    </label>
                    <Button className="ml-auto" onClick={() => router.get('/admin/reporte', { season: selected })}>Buscar</Button>
                </div>

                <div className="mb-6 grid gap-3 sm:grid-cols-3">
                    <Stat label="Beneficios otorgados" value={totals.granted} />
                    <Stat label="Beneficios canjeados" value={totals.redeemed} />
                    <Stat label="Tasa de canje" value={`${totals.rate}%`} />
                </div>

                <Table
                    head={['Aliado', 'Beneficio', { label: 'Otorgados', right: true }, { label: 'Canjeados', right: true }, { label: 'Disponibles', right: true }, { label: 'Vencidos', right: true }, { label: '% canje', right: true }]}
                    empty={rows.length === 0 ? 'Esta temporada no tiene beneficios configurados.' : null}
                >
                    {rows.map((r, i) => (
                        <tr key={i}>
                            <td className="px-3 py-2.5">{r.partner}</td>
                            <td className="px-3 py-2.5">{r.benefit}</td>
                            <td className="px-3 py-2.5 text-right">{r.granted}</td>
                            <td className="px-3 py-2.5 text-right">{r.redeemed}</td>
                            <td className="px-3 py-2.5 text-right">{r.available}</td>
                            <td className="px-3 py-2.5 text-right">{r.expired}</td>
                            <td className="px-3 py-2.5 text-right">
                                <div className="flex items-center justify-end gap-2">
                                    <div className="h-1.5 w-16 rounded bg-slate-100"><div className="h-1.5 rounded bg-brand-500" style={{ width: `${r.rate}%` }} /></div>
                                    <span className="w-9">{r.rate}%</span>
                                </div>
                            </td>
                        </tr>
                    ))}
                </Table>
            </Card>
        </Layout>
    );
}
