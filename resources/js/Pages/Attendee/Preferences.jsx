import { Link, useForm } from '@inertiajs/react';
import Layout from '@/Components/Layout';
import { Button, Card, Table, WeightDots } from '@/Components/ui';

/** Figura 1 · Mis preferencias */
export default function Preferences({ preferences }) {
    const initial = Object.fromEntries(preferences.map((p) => [p.id, p.weight]));
    const { data, setData, put, processing, isDirty, reset } = useForm({ weights: initial });
    const total = Object.values(data.weights).reduce((a, b) => a + b, 0);

    return (
        <Layout title="Mis preferencias">
            <Card title="Mis preferencias" subtitle="Indica cuánto te interesa cada una: 1 (poco) a 5 (mucho). Vuelve a pulsar el mismo círculo para quitarla.">
                <form onSubmit={(e) => { e.preventDefault(); put('/preferencias', { preserveScroll: true }); }}>
                    <Table head={['Preferencia', 'Tipo', 'Peso', { label: 'Influencia', right: true }]}>
                        {preferences.map((p) => {
                            const w = data.weights[p.id];
                            return (
                                <tr key={p.id}>
                                    <td className="px-3 py-2.5">{p.name}</td>
                                    <td className="px-3 py-2.5 text-slate-500">{p.type}</td>
                                    <td className="px-3 py-2.5">
                                        <WeightDots value={w} onChange={(v) => setData('weights', { ...data.weights, [p.id]: v })} />
                                    </td>
                                    <td className="px-3 py-2.5 text-right text-xs text-slate-500">
                                        {total > 0 && w > 0 ? `${Math.round((w / total) * 100)} %` : '—'}
                                    </td>
                                </tr>
                            );
                        })}
                    </Table>
                    <p className="mt-3 text-xs text-slate-500">
                        "Influencia" es el peso de cada preferencia sobre el total ({total}). Es lo que aporta a la
                        <em> afinidad por preferencias</em> cuando un evento tiene esa etiqueta.
                    </p>
                    <div className="mt-5 flex gap-3">
                        <Button disabled={processing || !isDirty}>Guardar</Button>
                        <Button type="button" variant="outline" onClick={() => reset()} disabled={!isDirty}>Cancelar</Button>
                        <Link href="/sugerencias" className="ml-auto self-center text-sm text-brand-600 hover:underline">Ver mis sugerencias →</Link>
                    </div>
                </form>
            </Card>
        </Layout>
    );
}
