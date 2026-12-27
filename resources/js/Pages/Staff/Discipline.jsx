import { router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Dialog, EmptyState, Input, PageHeader, Pagination, Panel, SearchBox, Select, Table, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { sentence } from '@/lib/format';

function RecordAction({ types, onClose }) {
    const form = useForm({ matric_no: '', offence: '', details: '', action: 'warning', starts_on: new Date().toISOString().slice(0, 10), ends_on: '', reference: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    return (
        <Dialog open size="lg" onClose={onClose} title="Record a disciplinary action" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button variant={form.data.action === 'warning' ? 'primary' : 'danger'} loading={form.processing} onClick={() => form.post('/staff/discipline', { onSuccess: onClose })}>Record</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Input label="Matric number" value={form.data.matric_no} onChange={set('matric_no')} error={form.errors.matric_no} required />
                <Select label="Action" value={form.data.action} onChange={set('action')} placeholder={false} options={Object.entries(types).map(([v, l]) => ({ value: v, label: l }))}
                    hint={{ warning: 'Recorded only; the student stays active.', suspension: 'Student status becomes suspended.', rustication: 'Student status becomes suspended until lifted.', expulsion: 'Student status becomes withdrawn.' }[form.data.action]} />
                <Input className="sm:col-span-2" label="Offence" value={form.data.offence} onChange={set('offence')} error={form.errors.offence} required />
                <Textarea className="sm:col-span-2" label="Details" value={form.data.details} onChange={set('details')} />
                <Input label="Starts" type="date" value={form.data.starts_on} onChange={set('starts_on')} error={form.errors.starts_on} required />
                <Input label="Ends (optional)" type="date" value={form.data.ends_on} onChange={set('ends_on')} error={form.errors.ends_on} />
                <Input className="sm:col-span-2" label="Panel or Senate reference" value={form.data.reference} onChange={set('reference')} />
            </div>
        </Dialog>
    );
}

export default function Discipline({ actions, filters, types }) {
    const [adding, setAdding] = useState(false);
    return (
        <PortalLayout title="Discipline">
            <PageHeader title="Disciplinary management" description="Warnings, suspensions, rustications and expulsions. Suspensions and expulsions change the student's status until lifted." actions={<Button icon={Plus} onClick={() => setAdding(true)}>Record action</Button>} />
            <Panel padded={false}>
                <div className="flex flex-wrap gap-3 border-b border-line px-5 py-3">
                    <SearchBox value={filters.search} placeholder="Matric number or surname" extra={{ status: filters.status }} />
                    <select className="field-input max-w-[10rem]" value={filters.status || ''} onChange={(e) => router.get('/staff/discipline', { ...filters, status: e.target.value || undefined }, { preserveState: true })} aria-label="Status">
                        <option value="">Any status</option><option value="active">Active</option><option value="lifted">Lifted</option>
                    </select>
                </div>
                {actions.data.length === 0 ? <div className="p-5"><EmptyState title="No records" /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Student</th><th>Offence</th><th>Action</th><th>Period</th><th>Status</th><th /></tr></thead>
                            <tbody>
                                {actions.data.map((a) => (
                                    <tr key={a.id}>
                                        <td><a href={`/staff/students/${a.student.matric_no.replaceAll('/', '-')}`} className="font-semibold text-forest-900 hover:underline">{a.student.name}</a><span className="block text-xs text-muted">{a.student.matric_no}</span></td>
                                        <td className="max-w-xs text-sm">{a.offence}{a.reference && <span className="block text-xs text-muted">Ref: {a.reference}</span>}</td>
                                        <td><Badge tone={a.action === 'warning' ? 'gold' : 'red'}>{a.action_label}</Badge></td>
                                        <td className="text-sm whitespace-nowrap">{a.starts_on}{a.ends_on ? ` – ${a.ends_on}` : ''}</td>
                                        <td><Badge status={a.status === 'active' ? 'pending' : 'lifted'}>{sentence(a.status)}</Badge></td>
                                        <td className="text-right">{a.status === 'active' && <Button size="sm" variant="secondary" onClick={() => confirm('Lift this action? If nothing else bars the student, they become active again.') && router.post(`/staff/discipline/${a.id}/lift`, {}, { preserveScroll: true })}>Lift</Button>}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={actions} /></div>
            </Panel>
            {adding && <RecordAction types={types} onClose={() => setAdding(false)} />}
        </PortalLayout>
    );
}
