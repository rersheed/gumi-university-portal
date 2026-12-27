import { useForm } from '@inertiajs/react';
import { Alert, Badge, Button, PageHeader, Panel, Select, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { sentence } from '@/lib/format';

export default function Deferment({ status, session, requests, hasOpen }) {
    const form = useForm({ sessions: 1, reason: '' });

    return (
        <PortalLayout title="Deferment">
            <PageHeader title="Deferment of studies" description="Ask to suspend your studies for one or two sessions for health, financial or family reasons. The Registry decides." />
            {status === 'deferred' && <Alert className="mb-5">Your studies are deferred. To resume, contact the Registry so they can reactivate you as a returning student.</Alert>}
            <div className="grid gap-6 lg:grid-cols-[24rem_minmax(0,1fr)]">
                <Panel title="New request">
                    {hasOpen ? <p className="text-sm text-muted">You already have a request or an active deferment.</p> : (
                        <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); form.post('/student/deferment', { onSuccess: () => form.reset() }); }}>
                            <p className="text-sm">Starting from the {session} session.</p>
                            <Select label="How long" value={form.data.sessions} onChange={(e) => form.setData('sessions', e.target.value)} placeholder={false} options={[{ value: 1, label: 'One session' }, { value: 2, label: 'Two sessions' }]} />
                            <Textarea label="Reason" rows={5} value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} error={form.errors.reason} hint="Bring supporting documents (e.g. a medical report) to the Registry." />
                            <Button type="submit" className="w-full" loading={form.processing}>Send request</Button>
                        </form>
                    )}
                </Panel>
                <Panel title="My requests" padded={requests.length === 0}>
                    {requests.length === 0 ? <p className="text-sm text-muted">No requests.</p> : (
                        <ul className="divide-y divide-line">
                            {requests.map((r) => (
                                <li key={r.id} className="px-5 py-3 text-sm">
                                    <div className="flex items-center justify-between gap-2"><span className="font-semibold">{r.session}, {r.sessions} session{r.sessions > 1 ? 's' : ''}</span><Badge status={r.status}>{sentence(r.status)}</Badge></div>
                                    <p className="mt-1 text-muted">{r.reason}</p>
                                    {r.comment && <p className="mt-1">Registry: {r.comment}</p>}
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </PortalLayout>
    );
}
