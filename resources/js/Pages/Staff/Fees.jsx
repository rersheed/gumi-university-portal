import { router, useForm } from '@inertiajs/react';
import { Copy, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Checkbox, Dialog, EmptyState, Input, PageHeader, Panel, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money, sentence } from '@/lib/format';

const purposes = [{ value: 'school_fees', label: 'School fees' }, { value: 'application', label: 'Application fee' }, { value: 'acceptance', label: 'Acceptance fee' }, { value: 'verification', label: 'Result verification' }];

function EditRule({ rule, onClose }) {
    const form = useForm({ amount: rule.amount, is_active: rule.is_active });
    return (
        <Dialog open onClose={onClose} title={`Change ${rule.fee_item.name}`} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.put(`/staff/fees/schedules/${rule.id}`, { preserveScroll: true, onSuccess: onClose })}>Save</Button></>}>
            <div className="space-y-4">
                <Input label="Amount (₦)" type="number" min="0" value={form.data.amount} onChange={(e) => form.setData('amount', e.target.value)} error={form.errors.amount} />
                <Checkbox label="Active (charged on new invoices)" checked={!!form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                <p className="text-xs text-muted">Invoices already generated keep their amounts.</p>
            </div>
        </Dialog>
    );
}

function CopyRules({ sessions, current, onClose }) {
    const form = useForm({ from_session_id: sessions[0]?.id || '', increase_percent: 0 });
    return (
        <Dialog open onClose={onClose} title={`Copy fee rules into ${current}`} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button icon={Copy} loading={form.processing} onClick={() => form.post('/staff/fees/copy', { onSuccess: onClose })}>Copy rules</Button></>}>
            <div className="space-y-4">
                <Select label="Copy from session" value={form.data.from_session_id} onChange={(e) => form.setData('from_session_id', e.target.value)} error={form.errors.from_session_id} placeholder={false} options={sessions.map((s) => ({ value: s.id, label: s.name }))} />
                <Input label="Change amounts by (%)" type="number" value={form.data.increase_percent} onChange={(e) => form.setData('increase_percent', e.target.value)} error={form.errors.increase_percent} hint="0 copies amounts as they are; 10 adds 10%. Amounts are rounded to the nearest ₦10." />
            </div>
        </Dialog>
    );
}

function Scope({ s }) {
    const parts = [
        s.level_type && (s.level_type === 'UG' ? 'Undergraduate' : 'Postgraduate'),
        s.faculty?.name, s.programme && `${s.programme.award} ${s.programme.name}`,
        s.level && `${s.level} level`, s.residency && { indigene: 'Kaduna indigenes', non_indigene: 'Non-indigenes', foreign: 'Foreign students' }[s.residency],
        s.student_type && (s.student_type === 'new' ? 'New students' : 'Returning students'),
    ].filter(Boolean);
    return parts.length ? <span className="text-sm">{parts.join(', ')}</span> : <span className="text-sm text-muted">Everyone</span>;
}

export default function Fees({ session, items, schedules, faculties, programmes, sessions = [] }) {
    const [itemOpen, setItemOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const [copying, setCopying] = useState(false);
    const item = useForm({ name: '', code: '', purpose: 'school_fees' });
    const rule = useForm({ fee_item_id: '', level_type: '', faculty_id: '', programme_id: '', level: '', residency: '', student_type: '', amount: '' });
    const set = (k) => (e) => rule.setData(k, e.target.value);

    return (
        <PortalLayout title="Fee rules">
            <PageHeader
                title={`Fee rules, ${session.name}`}
                description="Each rule says who pays a fee item and how much. Leave a filter empty to apply it to everyone; when several rules match a student, the most specific one wins."
                actions={<>
                    {sessions.length > 0 && <Button variant="secondary" icon={Copy} onClick={() => setCopying(true)}>Copy from another session</Button>}
                    <Button variant="secondary" icon={Plus} onClick={() => setItemOpen(true)}>New fee item</Button>
                </>}
            />
            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <Panel padded={schedules.length === 0}>
                    {schedules.length === 0 ? <EmptyState title="No fee rules for this session">Add rules with the form so students and applicants can pay.</EmptyState> : (
                        <div className="px-5">
                            <Table>
                                <thead><tr><th>Fee item</th><th>Applies to</th><th className="num">Amount</th><th /></tr></thead>
                                <tbody>
                                    {schedules.map((s) => (
                                        <tr key={s.id}>
                                            <td><span className="font-semibold">{s.fee_item.name}</span><span className="block"><Badge tone="grey">{purposes.find((p) => p.value === s.fee_item.purpose)?.label}</Badge></span></td>
                                            <td><Scope s={s} /></td>
                                            <td className="num font-semibold">{money(s.amount)}{!s.is_active && <span className="block text-xs font-normal text-muted">Inactive</span>}</td>
                                            <td className="w-20 text-right whitespace-nowrap">
                                                <button className="rounded p-1.5 text-muted hover:text-forest-800" onClick={() => setEditing(s)} aria-label="Edit"><Pencil className="size-4" /></button><button className="rounded p-1.5 text-muted hover:text-torch-600" onClick={() => confirm('Remove this fee rule?') && router.delete(`/staff/fees/schedules/${s.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        </div>
                    )}
                </Panel>
                <Panel title="Add a fee rule" className="h-fit">
                    <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); rule.post('/staff/fees/schedules', { preserveScroll: true, onSuccess: () => rule.reset('amount') }); }}>
                        <Select label="Fee item" value={rule.data.fee_item_id} onChange={set('fee_item_id')} error={rule.errors.fee_item_id} options={items.map((i) => ({ value: i.id, label: `${i.name} (${sentence(i.purpose)})` }))} required />
                        <Input label="Amount (₦)" type="number" min="0" value={rule.data.amount} onChange={set('amount')} error={rule.errors.amount} required />
                        <p className="pt-2 text-xs font-medium text-muted">Narrow it down (optional)</p>
                        <Select label="Level of study" value={rule.data.level_type} onChange={set('level_type')} placeholder="Any" options={[{ value: 'UG', label: 'Undergraduate' }, { value: 'PG', label: 'Postgraduate' }]} />
                        <Select label="Faculty" value={rule.data.faculty_id} onChange={set('faculty_id')} placeholder="Any" options={faculties.map((f) => ({ value: f.id, label: f.name }))} />
                        <Select label="Programme" value={rule.data.programme_id} onChange={set('programme_id')} placeholder="Any" options={programmes.map((p) => ({ value: p.id, label: `${p.award} ${p.name}` }))} />
                        <div className="grid grid-cols-2 gap-3">
                            <Select label="Level" value={rule.data.level} onChange={set('level')} placeholder="Any" options={[100, 200, 300, 400, 500, 600, 700, 800, 900].map((l) => ({ value: l, label: l }))} />
                            <Select label="Students" value={rule.data.student_type} onChange={set('student_type')} placeholder="Any" options={[{ value: 'new', label: 'New' }, { value: 'returning', label: 'Returning' }]} />
                        </div>
                        <Select label="Residency" value={rule.data.residency} onChange={set('residency')} placeholder="Any" options={[{ value: 'indigene', label: 'Kaduna indigene' }, { value: 'non_indigene', label: 'Non-indigene' }, { value: 'foreign', label: 'Foreign' }]} />
                        <Button type="submit" className="w-full" loading={rule.processing}>Add rule</Button>
                    </form>
                </Panel>
            </div>
            <Dialog open={itemOpen} onClose={() => setItemOpen(false)} title="New fee item" footer={<><Button variant="secondary" onClick={() => setItemOpen(false)}>Cancel</Button><Button loading={item.processing} onClick={() => item.post('/staff/fees/items', { onSuccess: () => { item.reset(); setItemOpen(false); } })}>Save fee item</Button></>}>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Input className="sm:col-span-2" label="Name" placeholder="e.g. Laboratory fee" value={item.data.name} onChange={(e) => item.setData('name', e.target.value)} error={item.errors.name} required />
                    <Input label="Code" placeholder="LAB" value={item.data.code} onChange={(e) => item.setData('code', e.target.value)} error={item.errors.code} required />
                    <Select label="Paid as part of" value={item.data.purpose} onChange={(e) => item.setData('purpose', e.target.value)} placeholder={false} options={purposes} />
                </div>
            </Dialog>
            {editing && <EditRule rule={editing} onClose={() => setEditing(null)} />}
            {copying && <CopyRules sessions={sessions} current={session.name} onClose={() => setCopying(false)} />}
        </PortalLayout>
    );
}
