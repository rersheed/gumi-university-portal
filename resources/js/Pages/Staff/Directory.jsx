import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Checkbox, Dialog, EmptyState, Input, PageHeader, Pagination, Panel, SearchBox, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { sentence } from '@/lib/format';

function Editor({ member, departments, faculties, roles, canAssignAdmin, nextRow, onClose }) {
    const form = useForm({
        staff_no: member?.staff_no || `SP/${nextRow}`, title: member?.title || '', surname: member?.surname || '', first_name: member?.first_name || '',
        other_names: member?.other_names || '', email: member?.email || '', phone: member?.phone || '', cadre: member?.cadre || 'academic',
        rank: member?.rank || '', department_id: member?.department_id || '', faculty_id: member?.faculty_id || '',
        status: member?.status || 'active', roles: member?.roles || [],
    });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const toggleRole = (r) => form.setData('roles', form.data.roles.includes(r) ? form.data.roles.filter((x) => x !== r) : [...form.data.roles, r]);
    const save = () => member
        ? form.put(`/staff/directory/${member.id}`, { preserveScroll: true, onSuccess: onClose })
        : form.post('/staff/directory', { preserveScroll: true, onSuccess: onClose });

    return (
        <Dialog open size="lg" onClose={onClose} title={member ? `Edit ${member.full_name}` : 'New staff account'} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={save}>{member ? 'Save changes' : 'Create account'}</Button></>}>
            <div className="grid gap-4 sm:grid-cols-3">
                <div>
                    <Input label="Staff number" value={form.data.staff_no} onChange={set('staff_no')} error={form.errors.staff_no} hint="SP/ senior, JP/ junior, then the row number" required />
                    {!member && (
                        <div className="mt-1.5 flex gap-1.5">
                            {[['SP', 'Senior'], ['JP', 'Junior']].map(([p, l]) => (
                                <button key={p} type="button" onClick={() => form.setData('staff_no', `${p}/${nextRow}`)} className="rounded border border-line px-2 py-0.5 text-xs font-semibold text-forest-800 hover:border-forest-600">{l} {p}/{nextRow}</button>
                            ))}
                        </div>
                    )}
                </div>
                <Input label="Title" value={form.data.title} onChange={set('title')} placeholder="Dr." />
                <Select label="Status" value={form.data.status} onChange={set('status')} placeholder={false} options={['active', 'on_leave', 'retired', 'inactive'].map((s) => ({ value: s, label: sentence(s) }))} />
                <Input label="Surname" value={form.data.surname} onChange={set('surname')} error={form.errors.surname} required />
                <Input label="First name" value={form.data.first_name} onChange={set('first_name')} error={form.errors.first_name} required />
                <Input label="Other names" value={form.data.other_names} onChange={set('other_names')} />
                <Input className="sm:col-span-2" label="Email" type="email" value={form.data.email} onChange={set('email')} error={form.errors.email} required />
                <Input label="Phone" value={form.data.phone} onChange={set('phone')} />
                <Select label="Cadre" value={form.data.cadre} onChange={set('cadre')} placeholder={false} options={[{ value: 'academic', label: 'Academic' }, { value: 'non_academic', label: 'Non-academic' }]} />
                <Input className="sm:col-span-2" label="Rank" value={form.data.rank} onChange={set('rank')} placeholder="e.g. Senior Lecturer" />
                <Select className="sm:col-span-2" label="Department" value={form.data.department_id} onChange={set('department_id')} placeholder="None" options={departments.map((d) => ({ value: d.id, label: d.name }))} />
                <Select label="Faculty (Dean)" value={form.data.faculty_id} onChange={set('faculty_id')} placeholder="None" options={faculties.map((f) => ({ value: f.id, label: f.name }))} />
            </div>
            <fieldset className="mt-5">
                <legend className="mb-2 text-sm font-medium">Roles</legend>
                <div className="grid gap-2 sm:grid-cols-2">
                    {Object.entries(roles).filter(([r]) => !['admin', 'super_admin'].includes(r) || canAssignAdmin).map(([r, label]) => (
                        <Checkbox key={r} label={label} checked={form.data.roles.includes(r)} onChange={() => toggleRole(r)} />
                    ))}
                </div>
            </fieldset>
        </Dialog>
    );
}

export default function Directory({ staff, filters, departments, faculties, roles, canAssignAdmin, nextRow }) {
    const [editing, setEditing] = useState(null);

    return (
        <PortalLayout title="Staff directory">
            <PageHeader title="Staff directory" description="Create accounts and decide what each person can do. New accounts get a temporary password to hand over in person." actions={<Button icon={Plus} onClick={() => setEditing('new')}>New staff</Button>} />
            <Panel padded={false}>
                <div className="flex flex-wrap gap-3 border-b border-line px-5 py-3">
                    <SearchBox value={filters.search} placeholder="Staff number, name or email" extra={{ cadre: filters.cadre }} />
                    <select className="field-input max-w-[12rem]" value={filters.cadre || ''} onChange={(e) => router.get('/staff/directory', { ...filters, cadre: e.target.value || undefined }, { preserveState: true })} aria-label="Cadre">
                        <option value="">All cadres</option><option value="academic">Academic</option><option value="non_academic">Non-academic</option>
                    </select>
                </div>
                {staff.data.length === 0 ? <div className="p-5"><EmptyState title="No staff match" /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Staff</th><th>Unit</th><th>Roles</th><th>Status</th><th /></tr></thead>
                            <tbody>
                                {staff.data.map((s) => (
                                    <tr key={s.id}>
                                        <td><span className="font-semibold">{[s.title, s.full_name].filter(Boolean).join(' ')}</span><span className="block text-xs text-muted">{s.staff_no}{s.category ? ` (${s.category})` : ''}, {s.rank || sentence(s.cadre)}</span></td>
                                        <td className="text-sm">{s.department?.name || s.faculty?.name || '—'}</td>
                                        <td><div className="flex flex-wrap gap-1">{(s.roles || []).map((r) => <Badge key={r} tone={r === 'super_admin' ? 'dark' : r === 'admin' ? 'gold' : 'green'}>{roles[r] || r}</Badge>)}</div></td>
                                        <td><Badge status={s.status}>{sentence(s.status)}</Badge></td>
                                        <td><button className="rounded p-1.5 text-muted hover:text-forest-800" onClick={() => setEditing(s)} aria-label="Edit"><Pencil className="size-4" /></button></td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={staff} /></div>
            </Panel>
            {editing && <Editor member={editing === 'new' ? null : editing} departments={departments} faculties={faculties} roles={roles} canAssignAdmin={canAssignAdmin} nextRow={nextRow} onClose={() => setEditing(null)} />}
        </PortalLayout>
    );
}
