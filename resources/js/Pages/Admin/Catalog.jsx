import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Layout, { catalogTabs } from '@/Components/Layout';
import { Button, Card, Field, Table, inputClass } from '@/Components/ui';

/** Vista genérica de CRUD: la usan todos los controladores que extienden CatalogController. */
export default function Catalog({ title, baseUrl, columns, fields, items }) {
    const empty = Object.fromEntries(fields.map((f) => [f.name, f.type === 'multiselect' ? [] : '']));
    const [editing, setEditing] = useState(null); // null = cerrado, 'new' o id
    const [confirmId, setConfirmId] = useState(null);
    const form = useForm(empty);
    const path = usePage().url.split('?')[0];
    const isCatalog = catalogTabs.some(([, href]) => href === path);

    const open = (item) => {
        form.clearErrors();
        form.setData(item ? { ...empty, ...item.form } : empty);
        setEditing(item ? item.id : 'new');
    };
    const close = () => setEditing(null);
    const submit = (e) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: close };
        editing === 'new' ? form.post(baseUrl, opts) : form.put(`${baseUrl}/${editing}`, opts);
    };

    return (
        <Layout title={title} wide>
            {isCatalog && (
                <div className="mb-4 flex gap-2">
                    {catalogTabs.map(([label, href]) => (
                        <Link key={href} href={href} className={`rounded-full px-4 py-1.5 text-sm ${href === path ? 'bg-brand-500 text-white' : 'bg-white text-slate-600 hover:bg-brand-50'}`}>
                            {label}
                        </Link>
                    ))}
                </div>
            )}
            <Card title={title} subtitle={`${items.length} registro(s)`} actions={<Button onClick={() => open(null)}>+ Nuevo</Button>}>
                {editing !== null && (
                    <form onSubmit={submit} className="mb-6 rounded-lg border border-brand-100 bg-brand-50/40 p-4">
                        <h2 className="mb-3 font-semibold">{editing === 'new' ? 'Nuevo registro' : 'Editar registro'}</h2>
                        <div className="grid gap-3 md:grid-cols-2">
                            {fields.map((f) => (
                                <Field key={f.name} label={`${f.label}${f.required ? ' *' : ''}`} error={form.errors[f.name]} className={f.type === 'textarea' || f.type === 'multiselect' ? 'md:col-span-2' : ''}>
                                    <Input field={f} value={form.data[f.name]} onChange={(v) => form.setData(f.name, v)} />
                                </Field>
                            ))}
                        </div>
                        <div className="mt-4 flex gap-2">
                            <Button disabled={form.processing}>Guardar</Button>
                            <Button type="button" variant="outline" onClick={close}>Cancelar</Button>
                        </div>
                    </form>
                )}

                <Table head={[...columns.map((c) => c.label), '']} empty={items.length === 0 ? 'Sin registros.' : null}>
                    {items.map((item) => (
                        <tr key={item.id} className={editing === item.id ? 'bg-brand-50' : ''}>
                            {columns.map((c) => (
                                <td key={c.key} className="px-3 py-2.5">{item.row[c.key] ?? '—'}</td>
                            ))}
                            <td className="whitespace-nowrap px-3 py-2.5 text-right">
                                {confirmId === item.id ? (
                                    <span className="inline-flex items-center gap-1.5">
                                        <span className="text-xs text-slate-500">¿Eliminar?</span>
                                        <Button size="sm" variant="danger" onClick={() => router.delete(`${baseUrl}/${item.id}`, { preserveScroll: true, onFinish: () => setConfirmId(null) })}>Sí</Button>
                                        <Button size="sm" variant="ghost" onClick={() => setConfirmId(null)}>No</Button>
                                    </span>
                                ) : (
                                    <span className="inline-flex gap-1.5">
                                        <Button size="sm" variant="outline" onClick={() => open(item)}>Editar</Button>
                                        <Button size="sm" variant="danger" onClick={() => setConfirmId(item.id)}>Eliminar</Button>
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

function Input({ field, value, onChange }) {
    switch (field.type) {
        case 'textarea':
            return <textarea rows={3} className={inputClass} value={value ?? ''} onChange={(e) => onChange(e.target.value)} />;
        case 'select':
            return (
                <select className={inputClass} value={value ?? ''} onChange={(e) => onChange(e.target.value)}>
                    <option value="">— Seleccione —</option>
                    {field.options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                </select>
            );
        case 'multiselect': {
            const selected = (value ?? []).map(Number);
            const toggle = (v) => onChange(selected.includes(v) ? selected.filter((x) => x !== v) : [...selected, v]);
            return (
                <div className="flex flex-wrap gap-2">
                    {field.options.map((o) => (
                        <button key={o.value} type="button" onClick={() => toggle(o.value)} className={`rounded-full border px-3 py-1 text-xs ${selected.includes(o.value) ? 'border-brand-500 bg-brand-500 text-white' : 'border-slate-300 bg-white text-slate-600'}`}>
                            {o.label}
                        </button>
                    ))}
                </div>
            );
        }
        default:
            return <input type={field.type} step={field.type === 'number' ? '0.01' : undefined} className={inputClass} value={value ?? ''} onChange={(e) => onChange(e.target.value)} />;
    }
}
