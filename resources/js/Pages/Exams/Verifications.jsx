import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Dialog, EmptyState, Input, PageHeader, Pagination, Panel, Select, Table, Tabs, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

function Decide({ item, limits, onClose }) {
    const form = useForm({ decision: 'upheld', ca: item.ca ?? '', exam: item.exam ?? '', response: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    return (
        <Dialog open onClose={onClose} title="Verification decision" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post(`/exams/verifications/${item.id}/decide`, { preserveScroll: true, onSuccess: onClose })}>Record decision</Button></>}>
            <p className="text-sm"><strong>{item.student}</strong>, {item.course} ({item.session}).</p>
            <p className="mt-1 text-sm">On record: CA {item.ca ?? '—'}, exam {item.exam ?? '—'}, total <strong>{item.total}</strong> ({item.grade}).</p>
            <p className="mt-3 mb-4 rounded bg-paper px-3 py-2 text-sm">{item.reason}</p>
            <div className="grid gap-4 sm:grid-cols-2">
                <Select className="sm:col-span-2" label="Outcome" value={form.data.decision} onChange={set('decision')} placeholder={false} options={[{ value: 'upheld', label: 'Score is correct' }, { value: 'corrected', label: 'Score needs correcting' }]} />
                {form.data.decision === 'corrected' && <>
                    <Input label={`CA /${limits.ca}`} type="number" value={form.data.ca} onChange={set('ca')} error={form.errors.ca} />
                    <Input label={`Exam /${limits.exam}`} type="number" value={form.data.exam} onChange={set('exam')} error={form.errors.exam} />
                </>}
                <Textarea className="sm:col-span-2" label="Message to the student" value={form.data.response} onChange={set('response')} error={form.errors.response} hint="e.g. Script re-marked; question 4 was not added. Total corrected from 47 to 55." />
            </div>
        </Dialog>
    );
}

export default function Verifications({ requests, status, counts, limits }) {
    const [deciding, setDeciding] = useState(null);
    const tab = (s, l) => ({ value: s, label: l, count: s === 'all' ? undefined : counts[s] || 0, href: `/exams/verifications?status=${s}` });
    return (
        <PortalLayout title="Result verification" wide>
            <PageHeader title="Result verification requests" description="Students who paid to have a published score re-checked. Corrections update the result and recalculate GPA." />
            <Tabs current={status} items={[tab('pending', 'To check'), tab('awaiting_payment', 'Awaiting payment'), tab('corrected', 'Corrected'), tab('upheld', 'Confirmed'), tab('all', 'All')]} />
            <Panel padded={requests.data.length === 0}>
                {requests.data.length === 0 ? <EmptyState title="Nothing here" /> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Student</th><th>Course</th><th className="num">Score</th><th>Reason</th><th>Status</th><th /></tr></thead>
                            <tbody>
                                {requests.data.map((r) => (
                                    <tr key={r.id}>
                                        <td className="text-sm">{r.student}<span className="block text-xs text-muted">{r.created_at}</span></td>
                                        <td className="text-sm">{r.course}<span className="block text-xs text-muted">{r.session}</span></td>
                                        <td className="num">{r.total} {r.grade}{r.new_total !== null && r.new_total !== r.old_total && <span className="block text-xs text-muted">was {r.old_total}</span>}</td>
                                        <td className="max-w-xs text-sm">{r.reason}{r.response && <span className="block text-xs text-muted">Reply: {r.response}</span>}</td>
                                        <td><Badge status={r.status}>{r.status_label}</Badge>{r.by && <span className="block text-xs text-muted">{r.by}</span>}</td>
                                        <td className="text-right">{r.status === 'pending' && <Button size="sm" onClick={() => setDeciding(r)}>Decide</Button>}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={requests} /></div>
            </Panel>
            {deciding && <Decide item={deciding} limits={limits} onClose={() => setDeciding(null)} />}
        </PortalLayout>
    );
}
