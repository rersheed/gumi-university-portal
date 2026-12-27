import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Dialog, EmptyState, PageHeader, Panel, Select, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money } from '@/lib/format';

export default function Verifications({ requests, results }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ result_id: '', reason: '' });

    return (
        <PortalLayout title="Result verification">
            <PageHeader
                title="Result verification"
                description="If you believe a published score is wrong, ask the Examinations office to check your script. A verification fee applies."
                actions={results.length > 0 && <Button onClick={() => setOpen(true)}>Request verification</Button>}
            />
            {requests.length === 0 ? <EmptyState title="No requests yet">Your requests and their outcomes will appear here.</EmptyState> : (
                <Panel padded={false}>
                    <ul className="divide-y divide-line">
                        {requests.map((r) => (
                            <li key={r.id} className="px-5 py-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-semibold">{r.course} <span className="font-normal text-muted">({r.session})</span></span>
                                    <Badge status={r.status}>{r.status_label}</Badge>
                                </div>
                                <p className="mt-1 text-sm text-muted">Requested {r.created_at}. Score at the time: {r.old_total}{r.new_total !== null && r.new_total !== r.old_total ? `, now ${r.new_total}` : ''}.</p>
                                {r.response && <p className="mt-2 rounded bg-forest-50 px-3 py-2 text-sm">{r.response}</p>}
                                {r.status === 'awaiting_payment' && r.invoice && (
                                    <div className="mt-2"><Button size="sm" variant="gold" href={`/pay/${r.invoice.reference}`} as="a">Pay {money(r.invoice.amount)}</Button></div>
                                )}
                            </li>
                        ))}
                    </ul>
                </Panel>
            )}
            <Dialog open={open} onClose={() => setOpen(false)} title="Request result verification"
                footer={<><Button variant="secondary" onClick={() => setOpen(false)}>Cancel</Button><Button loading={form.processing} onClick={() => form.post('/student/exams/verification', { onSuccess: () => setOpen(false) })}>Continue to payment</Button></>}>
                <div className="space-y-4">
                    <Select label="Course result" value={form.data.result_id} onChange={(e) => form.setData('result_id', e.target.value)} error={form.errors.result_id} options={results.map((r) => ({ value: r.id, label: r.label }))} />
                    <Textarea label="Why should it be checked?" rows={4} value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} error={form.errors.reason} hint="For example: my CA was not added, or I sat the paper but was marked absent." />
                </div>
            </Dialog>
        </PortalLayout>
    );
}
