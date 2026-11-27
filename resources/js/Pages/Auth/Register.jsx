import { Head, Link, useForm } from '@inertiajs/react';
import { Button, Field, inputClass } from '@/Components/ui';

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        first_name: '', last_name: '', email: '', birth_date: '', password: '', password_confirmation: '',
    });
    const input = (name, type = 'text') => (
        <input type={type} className={inputClass} value={data[name]} onChange={(e) => setData(name, e.target.value)} />
    );

    return (
        <div className="flex min-h-screen items-center justify-center bg-gradient-to-br from-brand-50 to-slate-100 px-4 py-8">
            <Head title="Registro" />
            <form onSubmit={(e) => { e.preventDefault(); post('/registro'); }} className="w-full max-w-md space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h1 className="text-xl font-semibold">Crear cuenta de asistente</h1>
                <div className="grid grid-cols-2 gap-3">
                    <Field label="Nombres" error={errors.first_name}>{input('first_name')}</Field>
                    <Field label="Apellidos" error={errors.last_name}>{input('last_name')}</Field>
                </div>
                <Field label="Correo" error={errors.email}>{input('email', 'email')}</Field>
                <Field label="Fecha de nacimiento" error={errors.birth_date}>{input('birth_date', 'date')}</Field>
                <Field label="Contraseña" error={errors.password}>{input('password', 'password')}</Field>
                <Field label="Confirmar contraseña">{input('password_confirmation', 'password')}</Field>
                <Button className="w-full" disabled={processing}>Registrarme</Button>
                <p className="text-center text-sm text-slate-500">
                    ¿Ya tienes cuenta? <Link href="/login" className="font-medium text-brand-500">Inicia sesión</Link>
                </p>
            </form>
        </div>
    );
}
