import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '@/Components/Layout';
import { Button, Card, Field, Table, inputClass } from '@/Components/ui';

const emptyRule = { preference_id: '', min_weight: '', min_checkins: '' };
const empty = { code: '', name: '', description: '', partner_id: '', season_id: '', rules: [{ ...emptyRule }] };

/** Gestión de beneficios y sus reglas (Core). */
export default function Benefits({ benefits, partners, seasons, preferences, filters }) {
    const [editing, setEditing] = useState(null);
    const [confirmId, setConfirmId] = useState(null);
    const form = useForm(empty);

    const open = (b) => {
        form.clearErrors();
        form.setData(b ? {
            code: b.code, name: b.name, description: b.description ?? '', partner_id: b.partner_id, season_id: b.season_id,
            rules: b.rules.map((r) => ({ preference_id: r.preference_id ?? '', min_weight: r.min_weight ?? '', min_checkins: r.min_checkins || '' })),
        } : empty);
        setEditing(b ? b.id : 'new');
    };
    const setRule = (i, key, v) => form.setData('rules', form.data.rules.map((r, j) => (j === i ? { ...r, [key]: v } : r)));
    const submit = (e) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: () => setEditing(null) };
        editing === 'new' ? form.post('/admin/beneficios', opts) : form.put(`/admin/beneficios/${editing}`, opts);
    };

    return (
        <Layout title="Beneficios" wide>
            <Card
                title="Beneficios y reglas"
                subtitle="Un usuario recibe el beneficio cuando cumple TODAS sus reglas. Cada regla exige un peso mínimo en una preferencia y/o un mínimo de check-ins en la temporada."
                actions={
                    <>
                        <select className={inputClass} value={filters.season ?? ''} onChange={(e) => router.get('/admin/beneficios', { season: e.target.value || undefined })}>
                            <option value="">Todas las temporadas</option>
                            {seasons.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                        </select>
                        <Button onClick={() => open(null)}>+ Nuevo</Button>
                    </>
                }
            >
                {editing !== null && (
                    <form onSubmit={submit} className="mb-6 rounded-lg border border-brand-100 bg-brand-50/40 p-4">
                        <div className="grid gap-3 md:grid-cols-2">
                            <Field label="Código *" error={form.errors.code}><input className={inputClass} value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} /></Field>
                            <Field label="Nombre *" error={form.errors.name}><input className={inputClass} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} /></Field>
                            <Field label="Aliado *" error={form.errors.partner_id}>
                                <select className={inputClass} value={form.data.partner_id} onChange={(e) => form.setData('partner_id', e.target.value)}>
                                    <option value="">— Seleccione —</option>
                                    {partners.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                                </select>
                            </Field>
                            <Field label="Temporada *" error={form.errors.season_id}>
                                <select className={inputClass} value={form.data.season_id} onChange={(e) => form.setData('season_id', e.target.value)}>
                                    <option value="">— Seleccione —</option>
                                    {seasons.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                                </select>
                            </Field>
                            <Field label="Descripción" className="md:col-span-2" error={form.errors.description}>
                                <input className={inputClass} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                            </Field>
                        </div>

                        <h3 className="mb-2 mt-5 text-sm font-semibold">Reglas (se deben cumplir todas)</h3>
                        {form.errors.rules && <p className="mb-2 text-xs text-red-600">{form.errors.rules}</p>}
                        <div className="space-y-2">
                            {form.data.rules.map((r, i) => (
                                <div key={i} className="grid items-end gap-2 rounded-md border border-slate-200 bg-white p-3 md:grid-cols-[2fr_1fr_1fr_auto]">
                                    <Field label="Preferencia (opcional)" error={form.errors[`rules.${i}.preference_id`]}>
                                        <select className={inputClass} value={r.preference_id} onChange={(e) => setRule(i, 'preference_id', e.target.value)}>
                                            <option value="">— Ninguna —</option>
                                            {preferences.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                                        </select>
                                    </Field>
                                    <Field label="Peso mínimo (1–5)" error={form.errors[`rules.${i}.min_weight`]}>
                                        <input type="number" min="1" max="5" disabled={!r.preference_id} className={inputClass} value={r.min_weight} onChange={(e) => setRule(i, 'min_weight', e.target.value)} />
                                    </Field>
                                    <Field label="Check-ins mínimos" error={form.errors[`rules.${i}.min_checkins`]}>
                                        <input type="number" min="0" className={inputClass} value={r.min_checkins} onChange={(e) => setRule(i, 'min_checkins', e.target.value)} />
                                    </Field>
                                    <Button type="button" variant="danger" size="sm" disabled={form.data.rules.length === 1} onClick={() => form.setData('rules', form.data.rules.filter((_, j) => j !== i))}>Quitar</Button>
                                </div>
                            ))}
                        </div>
                        <Button type="button" variant="ghost" size="sm" className="mt-2" onClick={() => form.setData('rules', [...form.data.rules, { ...emptyRule }])}>+ Agregar regla</Button>

                        <div className="mt-4 flex gap-2">
                            <Button disabled={form.processing}>Guardar</Button>
                            <Button type="button" variant="outline" onClick={() => setEditing(null)}>Cancelar</Button>
                        </div>
                    </form>
                )}

                <Table head={['Beneficio', 'Aliado', 'Temporada', 'Reglas', { label: 'Otorgados', right: true }, { label: 'Canjeados', right: true }, '']} empty={benefits.length === 0 ? 'Sin beneficios.' : null}>
                    {benefits.map((b) => (
                        <tr key={b.id} className="align-top">
                            <td className="px-3 py-3"><div className="font-medium">{b.name}</div><div className="text-xs text-slate-400">{b.code}</div></td>
                            <td className="px-3 py-3">{b.partner}</td>
                            <td className="px-3 py-3">{b.season}</td>
                            <td className="px-3 py-3">
                                <ul className="space-y-0.5 text-xs text-slate-600">
                                    {b.rules.map((r) => <li key={r.id}>• {r.text}</li>)}
                                </ul>
                            </td>
                            <td className="px-3 py-3 text-right">{b.granted}</td>
                            <td className="px-3 py-3 text-right">{b.redeemed}</td>
                            <td className="whitespace-nowrap px-3 py-3 text-right">
                                {confirmId === b.id ? (
                                    <span className="inline-flex items-center gap-1.5">
                                        <span className="text-xs text-slate-500">¿Eliminar?</span>
                                        <Button size="sm" variant="danger" onClick={() => router.delete(`/admin/beneficios/${b.id}`, { preserveScroll: true, onFinish: () => setConfirmId(null) })}>Sí</Button>
                                        <Button size="sm" variant="ghost" onClick={() => setConfirmId(null)}>No</Button>
                                    </span>
                                ) : (
                                    <span className="inline-flex gap-1.5">
                                        <Button size="sm" variant="outline" onClick={() => open(b)}>Editar</Button>
                                        <Button size="sm" variant="danger" onClick={() => setConfirmId(b.id)}>Eliminar</Button>
                                    </span>
                                )}
                            </td>
                        </tr>
                    ))}
                </Table>
            </Card>
        </Layout>
    );
}
