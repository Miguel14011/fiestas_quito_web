import Layout from '@/Components/Layout';
import { Card, Table } from '@/Components/ui';
import EventActions from './EventActions';

export default function History({ agenda, attended }) {
    return (
        <Layout title="Mi historial">
            <div className="grid gap-6">
                <Card title="Mi agenda" subtitle="Eventos que agendaste. Registra tu asistencia cuando llegues al evento.">
                    <Table head={['Evento', 'Temporada', 'Fecha', 'Zona', '']} empty={agenda.length === 0 ? 'No tienes eventos agendados.' : null}>
                        {agenda.map((e) => (
                            <tr key={e.id}>
                                <td className="px-3 py-2.5 font-medium">{e.title}</td>
                                <td className="px-3 py-2.5">{e.season}</td>
                                <td className="px-3 py-2.5">{e.start_at}</td>
                                <td className="px-3 py-2.5">{e.zone}</td>
                                <td className="px-3 py-2.5"><EventActions event={e} /></td>
                            </tr>
                        ))}
                    </Table>
                </Card>
                <Card title="Eventos a los que asistí" subtitle="Tus check-ins y calificaciones alimentan la afinidad por historial del motor.">
                    <Table head={['Evento', 'Temporada', 'Categoría', 'Check-in', { label: 'Mi calificación', right: true }]} empty={attended.length === 0 ? 'Todavía no registras asistencias.' : null}>
                        {attended.map((e) => (
                            <tr key={e.id}>
                                <td className="px-3 py-2.5 font-medium">{e.title}</td>
                                <td className="px-3 py-2.5">{e.season}</td>
                                <td className="px-3 py-2.5">{e.category}</td>
                                <td className="px-3 py-2.5">{e.checked_at}</td>
                                <td className="px-3 py-2.5"><EventActions event={e} /></td>
                            </tr>
                        ))}
                    </Table>
                </Card>
            </div>
        </Layout>
    );
}
