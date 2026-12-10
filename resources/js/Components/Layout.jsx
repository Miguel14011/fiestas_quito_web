import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const menus = {
    ASISTENTE: [
        ['Eventos', '/cartelera'],
        ['Sugerencias', '/sugerencias'],
        ['Beneficios', '/beneficios'],
        ['Historial', '/historial'],
        ['Preferencias', '/preferencias'],
    ],
    ORGANIZADOR: [['Mis eventos', '/eventos']],
    ADMIN: [
        ['Usuarios', '/admin/usuarios'],
        ['Eventos', '/eventos'],
        ['Catálogos', '/admin/temporadas', ['/admin/temporadas', '/admin/categorias', '/admin/zonas', '/admin/preferencias']],
        ['Aliados', '/admin/aliados'],
        ['Beneficios', '/admin/beneficios'],
        ['Canjes', '/admin/canjes'],
        ['Reportes', '/admin/reporte'],
    ],
};

export const catalogTabs = [
    ['Temporadas', '/admin/temporadas'],
    ['Categorías', '/admin/categorias'],
    ['Zonas', '/admin/zonas'],
    ['Preferencias', '/admin/preferencias'],
];

export default function Layout({ title, children, wide = false }) {
    const { auth, flash } = usePage().props;
    const path = usePage().url.split('?')[0];
    const [toast, setToast] = useState(null);

    useEffect(() => {
        const msg = flash?.success ? { type: 'success', text: flash.success } : flash?.error ? { type: 'error', text: flash.error } : null;
        setToast(msg);
        if (msg) {
            const t = setTimeout(() => setToast(null), 6000);
            return () => clearTimeout(t);
        }
    }, [flash]);

    const items = menus[auth?.role] ?? [];

    return (
        <div className="min-h-screen">
            <Head title={title} />
            <header className="sticky top-0 z-20 border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-8 gap-y-2 px-4 py-3">
                    <Link href="/" className="text-lg font-bold text-slate-800">
                        Fiestas de Quito <span className="text-brand-500">Live</span>
                    </Link>
                    <nav className="flex flex-1 flex-wrap gap-x-6 gap-y-1 text-sm">
                        {items.map(([label, href, group]) => {
                            const active = (group ?? [href]).some((h) => path.startsWith(h));
                            return (
                                <Link key={href} href={href} className={active ? 'font-semibold text-brand-500' : 'text-slate-600 hover:text-slate-900'}>
                                    {label}
                                </Link>
                            );
                        })}
                    </nav>
                    {auth && (
                        <div className="flex items-center gap-3">
                            <div className="hidden text-right text-xs leading-tight sm:block">
                                <div className="font-medium text-slate-700">{auth.name}</div>
                                <div className="text-slate-400">{auth.role}</div>
                            </div>
                            <span className="flex h-9 w-9 items-center justify-center rounded-full bg-brand-500 text-xs font-bold text-white">{auth.initials}</span>
                            <button onClick={() => router.post('/logout')} className="text-xs text-slate-500 hover:text-red-600">
                                Salir
                            </button>
                        </div>
                    )}
                </div>
            </header>

            {toast && (
                <div className="fixed right-4 top-20 z-30 max-w-sm">
                    <div className={`rounded-lg px-4 py-3 text-sm shadow-lg ${toast.type === 'success' ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'}`}>
                        {toast.text}
                        <button className="ml-3 opacity-70 hover:opacity-100" onClick={() => setToast(null)}>✕</button>
                    </div>
                </div>
            )}

            <main className={`mx-auto px-4 py-8 ${wide ? 'max-w-7xl' : 'max-w-5xl'}`}>{children}</main>
        </div>
    );
}
