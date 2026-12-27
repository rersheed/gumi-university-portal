import { router, useForm } from '@inertiajs/react';
import { BedDouble } from 'lucide-react';
import { Alert, Badge, Button, Details, EmptyState, PageHeader, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money } from '@/lib/format';

export default function Hostel({ session, eligible, allocation, roommates, hostels, rules, holdHours }) {
    const reserve = useForm({ hostel_id: '' });

    return (
        <PortalLayout title="Accommodation">
            <PageHeader title="Accommodation" description={`Hostel reservation for ${session}: reserve a bed, pay to confirm, then see your room and room mates.`} />

            {allocation ? (
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <Panel title="My room" actions={<Badge status={allocation.status} className="text-sm">{allocation.status === 'confirmed' ? 'Confirmed' : 'Reserved, awaiting payment'}</Badge>}>
                        <Details items={[['Hostel', allocation.hostel], ['Room', allocation.room], ['Bed', `Bed ${allocation.bed} of ${allocation.capacity}`], ['Fee', money(allocation.price)]]} />
                        {allocation.status === 'reserved' && (
                            <div className="mt-5 flex flex-wrap items-center gap-3 rounded-md bg-gold-50 p-4">
                                <p className="flex-1 text-sm">Pay before {allocation.expires_at} or the bed is released to someone else.</p>
                                {allocation.invoice && <Button variant="gold" href={`/pay/${allocation.invoice.reference}`} as="a">Pay {money(allocation.price)}</Button>}
                                <Button variant="danger-ghost" onClick={() => confirm('Cancel this reservation?') && router.post('/student/hostel/cancel')}>Cancel</Button>
                            </div>
                        )}
                    </Panel>
                    <Panel title="Room mates" padded={roommates.length === 0}>
                        {roommates.length === 0 ? <p className="text-sm text-muted">No one else in this room yet.</p> : (
                            <ul className="divide-y divide-line">
                                {roommates.map((m) => (
                                    <li key={m.matric_no} className="px-5 py-3 text-sm">
                                        <span className="font-semibold">{m.name}</span>
                                        <span className="block text-xs text-muted">Bed {m.bed}, {m.matric_no}, {m.programme} {m.level}L{m.phone ? `, ${m.phone}` : ''}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>
            ) : eligible ? (
                <Alert>{eligible}</Alert>
            ) : hostels.length === 0 ? (
                <EmptyState title="No hostels open">Student Affairs has not opened hostels for allocation yet.</EmptyState>
            ) : (
                <Panel title="Choose a hostel" description={`A bed is held for ${holdHours} hours while you pay.`} padded={false}>
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Hostel</th><th>Campus</th><th className="num">Free beds</th><th className="num">Fee</th><th /></tr></thead>
                            <tbody>
                                {hostels.map((h) => (
                                    <tr key={h.id}>
                                        <td className="font-semibold">{h.name}</td>
                                        <td className="text-sm">{h.campus || '—'}</td>
                                        <td className="num">{h.free} of {h.capacity}</td>
                                        <td className="num">{money(h.price)}</td>
                                        <td className="text-right">
                                            <Button size="sm" icon={BedDouble} disabled={!h.free} loading={reserve.processing && reserve.data.hostel_id === h.id}
                                                onClick={() => { reserve.transform(() => ({ hostel_id: h.id })); reserve.setData('hostel_id', h.id); reserve.post('/student/hostel/reserve'); }}>
                                                {h.free ? 'Reserve a bed' : 'Full'}
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                </Panel>
            )}

            {rules && <Panel title="Hostel rules" className="mt-6"><div className="max-w-3xl text-sm leading-relaxed whitespace-pre-line">{rules}</div></Panel>}
        </PortalLayout>
    );
}
