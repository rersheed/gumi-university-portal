import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Dialog, EmptyState, Input, PageHeader, Panel, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date, publicKey } from '@/lib/format';

function EventDialog({ event, session, categories, onClose }) {
    const form = useForm({ session_id: session.id, title: event?.title || '', starts_on: event?.starts_on || '', ends_on: event?.ends_on || '', category: event?.category || 'academic' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const save = () => event ? form.put(`/staff/content/calendar/${event.id}`, { preserveScroll: true, onSuccess: onClose }) : form.post('/staff/content/calendar', { preserveScroll: true, onSuccess: onClose });
    return (
        <Dialog open onClose={onClose} title={event ? 'Edit calendar entry' : 'Add calendar entry'} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={save}>Save</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Input className="sm:col-span-2" label="What" value={form.data.title} onChange={set('title')} error={form.errors.title} required />
                <Input label="From" type="date" value={form.data.starts_on} onChange={set('starts_on')} error={form.errors.starts_on} required />
                <Input label="To (optional)" type="date" value={form.data.ends_on} onChange={set('ends_on')} error={form.errors.ends_on} />
                <Select label="Type" value={form.data.category} onChange={set('category')} placeholder={false} options={Object.entries(categories).map(([v, l]) => ({ value: v, label: l }))} />
            </div>
        </Dialog>
    );
}

export default function Calendar({ session, sessions, events, categories }) {
    const [editing, setEditing] = useState(null);
    return (
        <PortalLayout title="Academic calendar">
            <PageHeader title="Academic calendar" description="Students see this under Academic calendar."
                actions={<>
                    <select className="field-input max-w-[10rem]" value={publicKey(session.name)} onChange={(e) => router.get('/staff/content/calendar', { session: e.target.value })} aria-label="Session">
                        {sessions.map((s) => <option key={s.id} value={publicKey(s.name)}>{s.name}</option>)}
                    </select>
                    <Button icon={Plus} onClick={() => setEditing('new')}>Add entry</Button>
                </>} />
            {events.length === 0 ? <EmptyState title={`No calendar for ${session.name} yet`} /> : (
                <Panel padded={false}>
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Dates</th><th>What</th><th>Type</th><th /></tr></thead>
                            <tbody>
                                {events.map((e) => (
                                    <tr key={e.id}>
                                        <td className="text-sm whitespace-nowrap">{date(e.starts_on)}{e.ends_on && e.ends_on !== e.starts_on ? ` – ${date(e.ends_on)}` : ''}</td>
                                        <td className="font-medium">{e.title}</td>
                                        <td><Badge tone="grey">{categories[e.category]}</Badge></td>
                                        <td className="text-right whitespace-nowrap">
                                            <button className="rounded p-1.5 text-muted hover:text-forest-800" onClick={() => setEditing(e)} aria-label="Edit"><Pencil className="size-4" /></button>
                                            <button className="rounded p-1.5 text-muted hover:text-torch-600" onClick={() => confirm('Remove this entry?') && router.delete(`/staff/content/calendar/${e.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                </Panel>
            )}
            {editing && <EventDialog event={editing === 'new' ? null : editing} session={session} categories={categories} onClose={() => setEditing(null)} />}
        </PortalLayout>
    );
}
