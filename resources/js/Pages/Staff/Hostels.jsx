import { Link, router, useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { BedDouble, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Checkbox, Dialog, EmptyState, Input, PageHeader, Panel, Select } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money, sentence } from '@/lib/format';

function HostelDialog({ hostel, onClose }) {
    const form = useForm({ name: hostel?.name || '', gender: hostel?.gender || 'male', campus: hostel?.campus || '', price: hostel?.price ?? 0, is_active: hostel?.is_active ?? true });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const save = () => hostel ? form.put(`/staff/hostels/${hostel.id}`, { preserveScroll: true, onSuccess: onClose }) : form.post('/staff/hostels', { onSuccess: onClose });
    return (
        <Dialog open onClose={onClose} title={hostel ? `Edit ${hostel.name}` : 'Add a hostel'} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={save}>Save</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Input className="sm:col-span-2" label="Name" value={form.data.name} onChange={set('name')} error={form.errors.name} required />
                <Select label="For" value={form.data.gender} onChange={set('gender')} placeholder={false} options={[{ value: 'male', label: 'Male students' }, { value: 'female', label: 'Female students' }, { value: 'mixed', label: 'Both' }]} />
                <Input label="Campus" value={form.data.campus} onChange={set('campus')} />
                <Input label="Fee per session (₦)" type="number" min="0" value={form.data.price} onChange={set('price')} error={form.errors.price} />
                <Checkbox className="self-end pb-2" label="Open for reservation" checked={!!form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
            </div>
        </Dialog>
    );
}

function RoomsDialog({ hostel, onClose }) {
    const form = useForm({ block: 'A', from: 1, to: 20, capacity: 4, prefix: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    return (
        <Dialog open onClose={onClose} title={`Add rooms to ${hostel.name}`} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post(`/staff/hostels/${hostel.id}/rooms`, { preserveScroll: true, onSuccess: onClose })}>Add rooms</Button></>}>
            <div className="grid gap-4 sm:grid-cols-3">
                <Input label="Block" value={form.data.block} onChange={set('block')} error={form.errors.block} />
                <Input label="Room numbers from" type="number" value={form.data.from} onChange={set('from')} error={form.errors.from} />
                <Input label="to" type="number" value={form.data.to} onChange={set('to')} error={form.errors.to} />
                <Input label="Beds per room" type="number" value={form.data.capacity} onChange={set('capacity')} error={form.errors.capacity} />
                <Input label="Prefix (optional)" value={form.data.prefix} onChange={set('prefix')} hint="e.g. G for G1, G2…" />
            </div>
        </Dialog>
    );
}

function AllocateDialog({ room, onClose }) {
    const form = useForm({ matric_no: '', room_id: room.id });
    return (
        <Dialog open onClose={onClose} title={`Allocate a bed in Block ${room.block}, Room ${room.room_no}`} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post('/staff/hostel-allocations', { preserveScroll: true, onSuccess: onClose })}>Allocate</Button></>}>
            <Input label="Student's matric number" value={form.data.matric_no} onChange={(e) => form.setData('matric_no', e.target.value)} error={form.errors.matric_no} hint="The student still pays the accommodation fee to confirm the bed." />
        </Dialog>
    );
}

export default function Hostels({ session, hostels, selected }) {
    const [dialog, setDialog] = useState(null);

    return (
        <PortalLayout title="Hostels" wide>
            <PageHeader title="Hostels and bed allocation" description={`Allocations for ${session}. Unpaid reservations are released automatically after the holding time.`} actions={<Button icon={Plus} onClick={() => setDialog({ type: 'hostel' })}>Add hostel</Button>} />
            {hostels.length === 0 ? <EmptyState title="No hostels yet" action={<Button icon={Plus} onClick={() => setDialog({ type: 'hostel' })}>Add the first hostel</Button>} /> : (
                <div className="grid gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
                    <ul className="space-y-2">
                        {hostels.map((h) => (
                            <li key={h.id}>
                                <Link href={`/staff/hostels?hostel=${h.id}`} preserveScroll className={clsx('block rounded-lg border bg-white p-4 hover:border-forest-600', selected?.id === h.id ? 'border-gold-400 ring-1 ring-gold-400' : 'border-line')}>
                                    <div className="flex items-center justify-between gap-2"><span className="font-semibold text-forest-950">{h.name}</span>{!h.is_active && <Badge tone="grey">Closed</Badge>}</div>
                                    <p className="text-xs text-muted">{sentence(h.gender)}, {h.campus || 'no campus set'}, {money(h.price)}</p>
                                    <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-paper"><div className="h-full rounded-full bg-forest-600" style={{ width: `${h.capacity ? (h.occupied / h.capacity) * 100 : 0}%` }} /></div>
                                    <p className="mt-1 text-xs text-muted">{h.occupied} of {h.capacity} beds taken, {h.rooms} rooms</p>
                                </Link>
                            </li>
                        ))}
                    </ul>
                    {selected && (
                        <Panel title={selected.name} actions={<>
                            <Button size="sm" variant="secondary" icon={Pencil} onClick={() => setDialog({ type: 'hostel', hostel: hostels.find((h) => h.id === selected.id) })}>Edit</Button>
                            <Button size="sm" icon={Plus} onClick={() => setDialog({ type: 'rooms', hostel: selected })}>Add rooms</Button>
                        </>}>
                            {selected.rooms.length === 0 ? <p className="text-sm text-muted">No rooms yet. Add them in blocks.</p> : (
                                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                    {selected.rooms.map((r) => (
                                        <div key={r.id} className={clsx('rounded-md border p-3', r.is_available ? 'border-line' : 'border-dashed border-line bg-paper opacity-70')}>
                                            <div className="flex items-center justify-between">
                                                <span className="text-sm font-semibold">Block {r.block}, Room {r.room_no}</span>
                                                <span className="text-xs text-muted tabular-nums">{r.occupants.length}/{r.capacity}</span>
                                            </div>
                                            <ul className="mt-2 space-y-1 text-xs">
                                                {r.occupants.map((o) => (
                                                    <li key={o.id} className="flex items-center justify-between gap-2">
                                                        <span>Bed {o.bed}: {o.name}</span>
                                                        <span className="flex items-center gap-1">
                                                            <Badge status={o.status}>{o.status === 'confirmed' ? 'Paid' : 'Held'}</Badge>
                                                            {o.status === 'reserved' && <button className="text-torch-600 hover:underline" onClick={() => confirm(`Release ${o.name}'s bed?`) && router.delete(`/staff/hostel-allocations/${o.id}`, { preserveScroll: true })}>Release</button>}
                                                        </span>
                                                    </li>
                                                ))}
                                            </ul>
                                            <div className="mt-2 flex gap-2">
                                                {r.is_available && r.occupants.length < r.capacity && <Button size="sm" variant="ghost" icon={BedDouble} onClick={() => setDialog({ type: 'allocate', room: r })}>Allocate</Button>}
                                                <Button size="sm" variant="ghost" onClick={() => router.put(`/staff/hostel-rooms/${r.id}`, { capacity: r.capacity, is_available: !r.is_available }, { preserveScroll: true })}>{r.is_available ? 'Close room' : 'Reopen'}</Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Panel>
                    )}
                </div>
            )}
            {dialog?.type === 'hostel' && <HostelDialog hostel={dialog.hostel} onClose={() => setDialog(null)} />}
            {dialog?.type === 'rooms' && <RoomsDialog hostel={dialog.hostel} onClose={() => setDialog(null)} />}
            {dialog?.type === 'allocate' && <AllocateDialog room={dialog.room} onClose={() => setDialog(null)} />}
        </PortalLayout>
    );
}
