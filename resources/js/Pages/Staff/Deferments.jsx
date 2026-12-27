import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Dialog, EmptyState, Input, PageHeader, Pagination, Panel, Select, Table, Tabs, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { sentence } from '@/lib/format';

function Decide({ item, decision, onClose }) {
    const form = useForm({ decision, comment: '' });
    const label = { approved: 'Approve deferment', rejected: 'Reject request', ended: 'End deferment (resume studies)' }[decision];
    return (
        <Dialog open onClose={onClose} title={label} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button variant={decision === 'rejected' ? 'danger' : 'primary'} loading={form.processing} onClick={() => form.post(`/staff/deferments/${item.id}/decide`, { preserveScroll: true, onSuccess: onClose })}>{label}</Button></>}>
            <p className="mb-3 text-sm"><strong>{item.student.name}</strong> ({item.student.matric_no}), {item.sessions} session(s) from {item.session}.</p>
            <p className="mb-4 rounded bg-paper px-3 py-2 text-sm">{item.reason}</p>
            {decision === 'approved' && <p className="mb-3 text-sm text-muted">The student's status becomes deferred and they cannot pay fees or register until the deferment ends.</p>}
            <Textarea label={decision === 'rejected' ? 'Reason (shown to the student)' : 'Comment (optional)'} value={form.data.comment} onChange={(e) => form.setData('comment', e.target.value)} error={form.errors.comment} />
        </Dialog>
    );
}

function RecordDeferment({ onClose }) {
    const form = useForm({ matric_no: '', sessions: 1, reason: '' });
    return (
        <Dialog open onClose={onClose} title="Record a deferment" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post('/staff/deferments', { onSuccess: onClose })}>Record and approve</Button></>}>
            <div className="space-y-4">
                <Input label="Matric number" value={form.data.matric_no} onChange={(e) => form.setData('matric_no', e.target.value)} error={form.errors.matric_no} required />
                <Select label="Length" value={form.data.sessions} onChange={(e) => form.setData('sessions', e.target.value)} placeholder={false} options={[{ value: 1, label: 'One session' }, { value: 2, label: 'Two sessions' }]} />
                <Textarea label="Reason" value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} error={form.errors.reason} required />
            </div>
        </Dialog>
    );
}

export default function Deferments({ deferments, status, counts }) {
    const [deciding, setDeciding] = useState(null);
    const [adding, setAdding] = useState(false);
    const tab = (s, l) => ({ value: s, label: l, count: s === 'all' ? undefined : counts[s] || 0, href: `/staff/deferments?status=${s}` });

    return (
        <PortalLayout title="Deferments">
            <PageHeader title="Deferment management" description="Requests from students, and deferments recorded by the Registry. Ending a deferment makes the student active again." actions={<Button icon={Plus} onClick={() => setAdding(true)}>Record deferment</Button>} />
            <Tabs current={status} items={[tab('requested', 'Requests'), tab('approved', 'Active'), tab('ended', 'Ended'), tab('rejected', 'Rejected'), tab('all', 'All')]} />
            <Panel padded={deferments.data.length === 0}>
                {deferments.data.length === 0 ? <EmptyState title="Nothing here" /> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Student</th><th>From</th><th>Reason</th><th>Status</th><th /></tr></thead>
                            <tbody>
                                {deferments.data.map((d) => (
                                    <tr key={d.id}>
                                        <td><a href={`/staff/students/${d.student.matric_no.replaceAll('/', '-')}`} className="font-semibold text-forest-900 hover:underline">{d.student.name}</a><span className="block text-xs text-muted">{d.student.matric_no}, {d.student.programme} {d.student.level}L</span></td>
                                        <td className="text-sm whitespace-nowrap">{d.session}, {d.sessions} session{d.sessions > 1 ? 's' : ''}</td>
                                        <td className="max-w-sm text-sm">{d.reason}{d.comment && <span className="block text-xs text-muted">Registry: {d.comment}</span>}</td>
                                        <td><Badge status={d.status}>{sentence(d.status)}</Badge><span className="block text-xs text-muted">{d.source === 'staff' ? 'Recorded by staff' : `Requested ${d.created_at}`}</span></td>
                                        <td className="text-right whitespace-nowrap">
                                            {d.status === 'requested' && <><Button size="sm" onClick={() => setDeciding([d, 'approved'])}>Approve</Button> <Button size="sm" variant="danger-ghost" onClick={() => setDeciding([d, 'rejected'])}>Reject</Button></>}
                                            {d.status === 'approved' && <Button size="sm" variant="secondary" onClick={() => setDeciding([d, 'ended'])}>End deferment</Button>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={deferments} /></div>
            </Panel>
            {deciding && <Decide item={deciding[0]} decision={deciding[1]} onClose={() => setDeciding(null)} />}
            {adding && <RecordDeferment onClose={() => setAdding(false)} />}
        </PortalLayout>
    );
}
