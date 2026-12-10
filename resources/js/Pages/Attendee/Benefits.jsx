import { useState } from 'react';
import Layout from '@/Components/Layout';
import { Badge, Card, Table } from '@/Components/ui';

const tabs = [
    ['DISPONIBLE', 'Disponibles'],
    ['CANJEADO', 'Canjeados'],
    ['VENCIDO', 'Vencidos'],
];

/** Figura 3 · Mis beneficios */
export default function Benefits({ benefits }) {
    const [tab, setTab] = useState('DISPONIBLE');
    const list = benefits.filter((b) => b.status === tab);

    return (
        <Layout title="Mis beneficios">
            <Card title="Mis beneficios" subtitle="Se otorgan automáticamente cuando cumples todas las reglas de un beneficio de la temporada. Para canjear uno, presenta su código en el local del aliado.">
                <div className="mb-4 flex gap-6 border-b border-slate-200 text-sm">
                    {tabs.map(([key, label]) => (
                        <button key={key} onClick={() => setTab(key)} className={`-mb-px border-b-2 pb-2 ${tab === key ? 'border-brand-500 font-semibold text-brand-500' : 'border-transparent text-slate-500'}`}>
                            {label} ({benefits.filter((b) => b.status === key).length})
                        </button>
                    ))}
                </div>
                <Table head={['Beneficio', 'Aliado', 'Temporada', 'Vence', 'Estado', '']} empty={list.length === 0 ? 'No hay beneficios en esta sección.' : null}>
                    {list.map((b) => (
                        <tr key={b.id}>
                            <td className="px-3 py-3">
                                <div className="font-medium">{b.name}</div>
                                <div className="text-[11px] text-slate-400">Regla: {b.rules.join(' · ')}</div>
                            </td>
                            <td className="px-3 py-3">{b.partner}</td>
                            <td className="px-3 py-3">{b.season}</td>
                            <td className="px-3 py-3">{b.expires}</td>
                            <td className="px-3 py-3"><Badge color={b.status}>{b.status.charAt(0) + b.status.slice(1).toLowerCase()}</Badge></td>
                            <td className="px-3 py-3 text-right">
                                {b.status === 'DISPONIBLE' && (
                                    <div className="text-xs">
                                        <div className="font-mono font-semibold text-brand-700">{b.code}</div>
                                        <div className="text-slate-400">Presenta este código en el local</div>
                                    </div>
                                )}
                                {b.status === 'CANJEADO' && (
                                    <div className="text-xs">
                                        <div className="font-mono font-semibold text-brand-700">{b.code}</div>
                                        <div className="text-slate-400">{b.redeemed_at}</div>
                                    </div>
                                )}
                            </td>
                        </tr>
                    ))}
                </Table>
            </Card>
        </Layout>
    );
}
