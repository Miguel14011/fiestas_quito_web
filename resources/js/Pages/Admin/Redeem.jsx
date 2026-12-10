import { router } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '@/Components/Layout';
import { Badge, Button, Card, Table, inputClass } from '@/Components/ui';

const statusLabel = (s) => s.charAt(0) + s.slice(1).toLowerCase();

/** Validar canje: el admin ingresa el código que presenta el asistente en el local del aliado. */
export default function Redeem({ code, searched, found, recent }) {
    const [value, setValue] = useState(code ?? '');

    const search = (e) => {
        e.preventDefault();
        router.get('/admin/canjes', { code: value.trim() }, { preserveState: true });
    };

    return (
        <Layout title="Validar canje">
            <Card title="Validar canje" subtitle="Ingresa el código que presenta el asistente. Solo se confirman beneficios disponibles de temporadas vigentes.">
                <form onSubmit={search} className="flex flex-wrap gap-2">
                    <input
                        autoFocus
                        value={value}
                        onChange={(e) => setValue(e.target.value.toUpperCase())}
                        placeholder="FQL-XXXXXXXX"
                        aria-label="Código de canje"
                        className={`${inputClass} max-w-xs font-mono uppercase tracking-wider`}
                    />
                    <Button type="submit" disabled={value.trim() === ''}>Buscar</Button>
                </form>

                {searched && !found && (
                    <p className="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-700">No existe un beneficio con el código «{code}».</p>
                )}

                {found && (
                    <div className="mt-5 rounded-lg border border-slate-200 p-4">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div className="font-mono text-sm font-semibold text-brand-700">{found.code}</div>
                                <div className="mt-1 text-lg font-semibold text-slate-800">{found.benefit}</div>
                                <div className="text-sm text-slate-500">{found.partner} · {found.season} · vence {found.expires}</div>
                                <div className="mt-2 text-sm">
                                    <span className="font-medium">{found.user}</span> <span className="text-slate-400">({found.email})</span>
                                </div>
                                <div className="text-xs text-slate-400">
                                    Otorgado el {found.granted_at}{found.redeemed_at && ` · canjeado el ${found.redeemed_at}`}
                                </div>
                            </div>
                            <div className="flex flex-col items-end gap-2">
                                <Badge color={found.status}>{statusLabel(found.status)}</Badge>
                                {found.status === 'DISPONIBLE' && (
                                    <Button variant="success" onClick={() => router.post(`/admin/canjes/${found.id}`, {}, { preserveScroll: true })}>
                                        Confirmar canje
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </Card>

            <Card title="Últimos canjes" className="mt-6">
                <Table head={['Código', 'Beneficio', 'Aliado', 'Asistente', 'Fecha']} empty={recent.length === 0 ? 'Aún no hay canjes.' : null}>
                    {recent.map((r) => (
                        <tr key={r.id}>
                            <td className="px-3 py-2.5 font-mono text-xs">{r.code}</td>
                            <td className="px-3 py-2.5">{r.benefit}</td>
                            <td className="px-3 py-2.5">{r.partner}</td>
                            <td className="px-3 py-2.5">{r.user}</td>
                            <td className="px-3 py-2.5 text-slate-500">{r.redeemed_at}</td>
                        </tr>
                    ))}
                </Table>
            </Card>
        </Layout>
    );
}
