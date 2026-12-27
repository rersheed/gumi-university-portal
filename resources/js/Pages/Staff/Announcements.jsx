import { router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { Badge, Button, EmptyState, Input, PageHeader, Panel, Select, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date, sentence } from '@/lib/format';

export default function Announcements({ announcements }) {
    const form = useForm({ audience: 'all', title: '', body: '' });
    return (
        <PortalLayout title="Announcements">
            <PageHeader title="Announcements" description="Notices appear on the dashboards of the audience you choose, and on the home page when sent to everyone." />
            <div className="grid gap-6 lg:grid-cols-[24rem_minmax(0,1fr)]">
                <Panel title="New announcement">
                    <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); form.post('/staff/announcements', { onSuccess: () => form.reset() }); }}>
                        <Select label="Audience" value={form.data.audience} onChange={(e) => form.setData('audience', e.target.value)} placeholder={false} options={[{ value: 'all', label: 'Everyone' }, { value: 'applicants', label: 'Applicants' }, { value: 'students', label: 'Students' }, { value: 'staff', label: 'Staff' }]} />
                        <Input label="Title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} error={form.errors.title} required />
                        <Textarea label="Message" rows={6} value={form.data.body} onChange={(e) => form.setData('body', e.target.value)} error={form.errors.body} required />
                        <Button type="submit" className="w-full" loading={form.processing}>Publish</Button>
                    </form>
                </Panel>
                <div className="space-y-3">
                    {announcements.length === 0 && <EmptyState title="No announcements yet" />}
                    {announcements.map((a) => (
                        <Panel key={a.id}>
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="text-xs text-muted">{date(a.published_at)} <Badge tone="grey" className="ml-1">{a.audience === 'all' ? 'Everyone' : sentence(a.audience)}</Badge></p>
                                    <h2 className="mt-1 text-lg font-semibold text-forest-950">{a.title}</h2>
                                    <p className="mt-1 text-sm whitespace-pre-line">{a.body}</p>
                                </div>
                                <button className="rounded p-1.5 text-muted hover:bg-torch-50 hover:text-torch-600" onClick={() => confirm('Remove this announcement?') && router.delete(`/staff/announcements/${a.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button>
                            </div>
                        </Panel>
                    ))}
                </div>
            </div>
        </PortalLayout>
    );
}
