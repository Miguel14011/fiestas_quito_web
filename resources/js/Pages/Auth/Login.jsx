import { Head, Link, useForm } from '@inertiajs/react';
import { Button, Field, inputClass } from '@/Components/ui';

const demo = [
    ['Asistente (con historial)', 'maria@fiestasquito.ec'],
    ['Asistente (nuevo)', 'nuevo@fiestasquito.ec'],
    ['Organizador', 'organizador@fiestasquito.ec'],
    ['Administrador', 'admin@fiestasquito.ec'],
];

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({ email: '', password: '', remember: false });
    const submit = (e) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-gradient-to-br from-brand-50 to-slate-100 px-4">
            <Head title="Iniciar sesión" />
            <div className="w-full max-w-md">
                <h1 className="mb-1 text-center text-2xl font-bold">
                    Fiestas de Quito <span className="text-brand-500">Live</span>
                </h1>
                <p className="mb-6 text-center text-sm text-slate-500">Eventos y beneficios de la temporada festiva</p>
                <form onSubmit={submit} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <Field label="Correo" error={errors.email}>
                        <input type="email" className={inputClass} value={data.email} onChange={(e) => setData('email', e.target.value)} autoFocus />
                    </Field>
                    <Field label="Contraseña" error={errors.password}>
                        <input type="password" className={inputClass} value={data.password} onChange={(e) => setData('password', e.target.value)} />
                    </Field>
                    <label className="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" checked={data.remember} onChange={(e) => setData('remember', e.target.checked)} /> Recordarme
                    </label>
                    <Button className="w-full" disabled={processing}>Ingresar</Button>
                    <p className="text-center text-sm text-slate-500">
                        ¿No tienes cuenta? <Link href="/registro" className="font-medium text-brand-500">Regístrate</Link>
                    </p>
                </form>

                <div className="mt-6 rounded-xl border border-dashed border-slate-300 bg-white/60 p-4 text-sm">
                    <p className="mb-2 font-medium text-slate-600">Cuentas de demostración (contraseña: <code>password</code>)</p>
                    <div className="grid gap-1">
                        {demo.map(([label, email]) => (
                            <button key={email} type="button" onClick={() => setData({ ...data, email, password: 'password' })} className="flex justify-between rounded px-2 py-1 text-left hover:bg-brand-50">
                                <span className="text-slate-600">{label}</span>
                                <span className="text-brand-600">{email}</span>
                            </button>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}
