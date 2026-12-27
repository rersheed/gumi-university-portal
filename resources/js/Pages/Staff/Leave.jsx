import { useForm } from '@inertiajs/react';
import { Badge, Button, EmptyState, Input, PageHeader, Panel, Select, Table, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date, sentence } from '@/lib/format';

export default function Leave({ requests }) {
    const form = useForm({ type: 'annual', starts_on: '', ends_on: '', reason: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);

    return (
        <PortalLayout title="Leave">
            <PageHeader title="Leave" description="Requests go to your Head of Department or Human Resources for approval." />
            <div className="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
                <Panel title="Request leave">
                    <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); form.post('/staff/leave', { onSuccess: () => form.reset() }); }}>
                        <Select label="Type of leave" value={form.data.type} onChange={set('type')} placeholder={false} options={['annual', 'casual', 'sick', 'study', 'maternity'].map((t) => ({ value: t, label: sentence(t) }))} />
                        <div className="grid grid-cols-2 gap-3">
                            <Input label="From" type="date" value={form.data.starts_on} onChange={set('starts_on')} error={form.errors.starts_on} required />
                            <Input label="To" type="date" value={form.data.ends_on} onChange={set('ends_on')} error={form.errors.ends_on} required />
                        </div>
                        <Textarea label="Reason" value={form.data.reason} onChange={set('reason')} error={form.errors.reason} />
                        <Button type="submit" className="w-full" loading={form.processing}>Send request</Button>
                    </form>
                </Panel>
                <Panel title="My requests" padded={requests.length === 0}>
                    {requests.length === 0 ? <EmptyState title="No leave requests yet" /> : (
                        <div className="px-5">
                            <Table>
                                <thead><tr><th>Type</th><th>Dates</th><th className="num">Days</th><th>Status</th></tr></thead>
                                <tbody>
                                    {requests.map((r) => (
                                        <tr key={r.id}>
                                            <td>{sentence(r.type)}</td>
                                            <td>{date(r.starts_on)} to {date(r.ends_on)}</td>
                                            <td className="num">{r.days}</td>
                                            <td>
                                                <Badge status={r.status}>{sentence(r.status)}</Badge>
                                                {r.review_comment && <p className="mt-1 text-xs text-muted">{r.review_comment}</p>}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        </div>
                    )}
                </Panel>
            </div>
        </PortalLayout>
    );
}
