// Componentes de interfaz reutilizables (estilo de los wireframes).

export function Card({ title, subtitle, actions, children, className = '' }) {
    return (
        <section className={`rounded-xl border border-slate-200 bg-white p-6 shadow-sm ${className}`}>
            {(title || actions) && (
                <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        {title && <h1 className="text-xl font-semibold text-slate-800">{title}</h1>}
                        {subtitle && <p className="mt-1 text-sm text-slate-500">{subtitle}</p>}
                    </div>
                    {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
                </div>
            )}
            {children}
        </section>
    );
}

const variants = {
    primary: 'bg-brand-500 text-white hover:bg-brand-600 border-brand-500',
    outline: 'bg-white text-brand-600 border-brand-500 hover:bg-brand-50',
    ghost: 'bg-transparent text-slate-600 border-transparent hover:bg-slate-100',
    danger: 'bg-white text-red-600 border-red-300 hover:bg-red-50',
    success: 'bg-emerald-600 text-white border-emerald-600 hover:bg-emerald-700',
};

export function Button({ variant = 'primary', size = 'md', className = '', ...props }) {
    const sizes = { sm: 'px-3 py-1 text-xs', md: 'px-4 py-2 text-sm' };
    return (
        <button
            className={`inline-flex items-center justify-center gap-1 rounded-md border font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 ${variants[variant]} ${sizes[size]} ${className}`}
            {...props}
        />
    );
}

export function Stat({ label, value, hint }) {
    return (
        <div className="rounded-lg border border-slate-200 bg-white px-4 py-3">
            <div className="text-xs text-slate-500">{label}</div>
            <div className="mt-1 text-2xl font-bold text-slate-800">{value}</div>
            {hint && <div className="text-xs text-slate-400">{hint}</div>}
        </div>
    );
}

const badgeColors = {
    DISPONIBLE: 'bg-emerald-100 text-emerald-800',
    CANJEADO: 'bg-brand-100 text-brand-700',
    VENCIDO: 'bg-slate-200 text-slate-600',
    gray: 'bg-slate-100 text-slate-600',
    blue: 'bg-brand-100 text-brand-700',
    green: 'bg-emerald-100 text-emerald-800',
    amber: 'bg-amber-100 text-amber-800',
};

export function Badge({ color = 'gray', children }) {
    return <span className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-medium ${badgeColors[color] ?? badgeColors.gray}`}>{children}</span>;
}

export function Field({ label, error, children, className = '' }) {
    return (
        <label className={`block ${className}`}>
            <span className="mb-1 block text-xs font-medium text-slate-600">{label}</span>
            {children}
            {error && <span className="mt-1 block text-xs text-red-600">{error}</span>}
        </label>
    );
}

export const inputClass =
    'w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100';

export function Table({ head, children, empty }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
                <thead>
                    <tr className="border-b-2 border-slate-200 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        {head.map((h, i) => (
                            <th key={i} className={`px-3 py-2 ${h.right ? 'text-right' : ''}`}>{h.label ?? h}</th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">{children}</tbody>
            </table>
            {empty && <p className="py-8 text-center text-sm text-slate-400">{empty}</p>}
        </div>
    );
}

/** Peso de 1 a 5 con círculos (Figura 1). */
export function WeightDots({ value, onChange }) {
    return (
        <div className="flex items-center gap-1.5">
            {[1, 2, 3, 4, 5].map((n) => (
                <button
                    key={n}
                    type="button"
                    aria-label={`Peso ${n}`}
                    onClick={() => onChange(value === n ? 0 : n)}
                    className={`h-6 w-6 rounded-full border-2 transition ${n <= value ? 'border-brand-500 bg-brand-500' : 'border-brand-500 bg-white hover:bg-brand-50'}`}
                />
            ))}
            <span className="ml-2 w-4 text-sm text-slate-500">{value || '–'}</span>
        </div>
    );
}

/** Calificación 1–5 con estrellas. */
export function Stars({ value, onRate, size = 'text-lg' }) {
    return (
        <span className="inline-flex">
            {[1, 2, 3, 4, 5].map((n) => (
                <button
                    key={n}
                    type="button"
                    disabled={!onRate}
                    onClick={() => onRate?.(n)}
                    className={`${size} leading-none ${n <= (value ?? 0) ? 'text-amber-400' : 'text-slate-300'} ${onRate ? 'hover:scale-110' : 'cursor-default'}`}
                    aria-label={`${n} estrellas`}
                >
                    ★
                </button>
            ))}
        </span>
    );
}

/** Barra horizontal 0–1 para los componentes del puntaje. */
export function ScoreBar({ value, color = 'bg-brand-500' }) {
    return (
        <div className="h-1.5 w-full rounded bg-slate-100">
            <div className={`h-1.5 rounded ${color}`} style={{ width: `${Math.round(value * 100)}%` }} />
        </div>
    );
}
