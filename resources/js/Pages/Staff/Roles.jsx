import { router, useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { KeyRound, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge, Button, Dialog, EmptyState, PageHeader, Pagination, Panel, SearchBox, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { sentence } from '@/lib/format';

const tone = (r) => (r === 'super_admin' ? 'dark' : r === 'admin' ? 'gold' : 'green');

/** Roles are bundles; permissions can also be given one by one. A permission that comes with a ticked role is shown as included. */
function AccessDialog({ member, roles, permissionGroups, canGrantSuperOnly, onClose }) {
    const form = useForm({ roles: member.roles, permissions: member.permissions, status: member.status });
    const [tab, setTab] = useState('permissions');
    const toggle = (field, key) => form.setData(field, form.data[field].includes(key) ? form.data[field].filter((r) => r !== key) : [...form.data[field], key]);

    // Which ticked roles give each permission, recalculated as roles are ticked.
    const via = useMemo(() => {
        const map = {};
        roles.filter((r) => form.data.roles.includes(r.key)).forEach((r) => r.permissions.forEach((p) => { (map[p] ||= []).push(r.label); }));
        return map;
    }, [form.data.roles, roles]);
    const total = new Set([...Object.keys(via), ...form.data.permissions]).size;

    return (
        <Dialog
            open
            size="lg"
            onClose={onClose}
            title={`Access for ${member.name}`}
            footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button icon={ShieldCheck} loading={form.processing} onClick={() => form.put(`/staff/roles/${member.id}`, { preserveScroll: true, onSuccess: onClose })}>Save access</Button></>}
        >
            <p className="mb-3 text-sm text-muted">{member.staff_no}{member.unit ? `, ${member.unit}` : ''}{member.rank ? `, ${member.rank}` : ''}. {total} permission{total === 1 ? '' : 's'} in total.</p>
            <div className="mb-4 flex gap-2 border-b border-line">
                {[['permissions', 'Permissions'], ['roles', 'Roles (bundles)']].map(([k, l]) => (
                    <button key={k} type="button" onClick={() => setTab(k)} className={clsx('-mb-px border-b-2 px-3 py-2 text-sm font-semibold', tab === k ? 'border-gold-400 text-forest-950' : 'border-transparent text-muted hover:text-forest-800')}>{l}</button>
                ))}
            </div>

            {tab === 'permissions' && (
                <div className="space-y-5">
                    <p className="text-xs text-muted">Tick exactly what this person may do. A permission that comes with one of their roles is already included and cannot be removed here; remove the role instead.</p>
                    {permissionGroups.map((g) => (
                        <section key={g.group}>
                            <h3 className="mb-2 text-xs font-semibold tracking-wide text-forest-800 uppercase">{g.group}</h3>
                            <ul className="space-y-1.5">
                                {g.permissions.map((p) => {
                                    const fromRole = via[p.key];
                                    const on = Boolean(fromRole) || form.data.permissions.includes(p.key);
                                    const locked = Boolean(fromRole) || (p.super_only && !canGrantSuperOnly);
                                    return (
                                        <li key={p.key}>
                                            <label className={clsx('flex gap-3 rounded-md border px-3 py-2', on ? 'border-forest-700 bg-forest-50' : 'border-line', locked ? 'cursor-default opacity-90' : 'cursor-pointer hover:border-forest-600')}>
                                                <input type="checkbox" className="mt-0.5 size-4 accent-forest-800" checked={on} disabled={locked} onChange={() => toggle('permissions', p.key)} />
                                                <span className="min-w-0">
                                                    <span className="block text-sm font-semibold text-forest-950">{p.label}</span>
                                                    <span className="block text-xs text-muted">{p.description}</span>
                                                    {fromRole && <span className="mt-0.5 block text-xs font-medium text-forest-700">Included with {fromRole.join(', ')}</span>}
                                                </span>
                                            </label>
                                        </li>
                                    );
                                })}
                            </ul>
                        </section>
                    ))}
                </div>
            )}

            {tab === 'roles' && (
                <ul className="space-y-2">
                    {roles.map((r) => {
                        const on = form.data.roles.includes(r.key);
                        return (
                            <li key={r.key}>
                                <label className={clsx('flex cursor-pointer gap-3 rounded-md border px-4 py-3', on ? 'border-forest-700 bg-forest-50' : 'border-line hover:border-forest-600')}>
                                    <input type="checkbox" className="mt-0.5 size-4 accent-forest-800" checked={on} onChange={() => toggle('roles', r.key)} disabled={member.is_me && r.key === 'super_admin'} />
                                    <span>
                                        <span className="block text-sm font-semibold text-forest-950">{r.label}</span>
                                        <span className="block text-xs text-muted">{r.description}</span>
                                        <span className="mt-0.5 block text-xs text-forest-700">{r.permissions.length} permission{r.permissions.length === 1 ? '' : 's'}</span>
                                    </span>
                                </label>
                            </li>
                        );
                    })}
                </ul>
            )}

            <div className="mt-5 max-w-xs">
                <Select label="Account status" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)} placeholder={false} options={['active', 'on_leave', 'retired', 'inactive'].map((s) => ({ value: s, label: sentence(s) }))} hint="Inactive and retired accounts cannot sign in." />
            </div>
        </Dialog>
    );
}

export default function Roles({ staff, roles, permissionGroups, canGrantSuperOnly, filters }) {
    const [editing, setEditing] = useState(null);
    const label = Object.fromEntries(roles.map((r) => [r.key, r.label]));
    const permLabel = Object.fromEntries(permissionGroups.flatMap((g) => g.permissions.map((p) => [p.key, p.label])));
    const go = (patch) => router.get('/staff/roles', { ...filters, ...patch }, { preserveState: true, replace: true });

    return (
        <PortalLayout title="Roles and access">
            <PageHeader title="Roles and access" description="Give each staff member exactly the functions they need: whole roles, or single permissions such as verifying O'level uploads only. Changes take effect on their next page load and are recorded in the audit log." />

            <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {roles.map((r) => (
                    <button
                        key={r.key}
                        onClick={() => go({ role: filters.role === r.key ? undefined : r.key, page: undefined })}
                        className={clsx('rounded-lg border bg-white p-4 text-left transition-colors hover:border-forest-600', filters.role === r.key ? 'border-gold-400 ring-1 ring-gold-400' : 'border-line')}
                    >
                        <span className="flex items-center justify-between gap-2">
                            <span className="text-sm font-semibold text-forest-950">{r.label}</span>
                            <span className="font-serif text-xl font-semibold text-forest-900 tabular-nums">{r.count}</span>
                        </span>
                        <span className="mt-1 line-clamp-2 block text-xs text-muted">{r.description}</span>
                    </button>
                ))}
            </div>

            <Panel padded={false}>
                <div className="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3">
                    <SearchBox value={filters.search} placeholder="Staff number, name or email" extra={{ role: filters.role, permission: filters.permission }} />
                    <select className="field-input max-w-xs" value={filters.permission || ''} onChange={(e) => go({ permission: e.target.value || undefined, page: undefined })} aria-label="Who can">
                        <option value="">Anyone</option>
                        {permissionGroups.map((g) => (
                            <optgroup key={g.group} label={g.group}>
                                {g.permissions.map((p) => <option key={p.key} value={p.key}>Who can: {p.label}</option>)}
                            </optgroup>
                        ))}
                    </select>
                    {filters.role && <Button size="sm" variant="ghost" onClick={() => go({ role: undefined })}>Showing {label[filters.role]} only. Show everyone</Button>}
                </div>
                {staff.data.length === 0 ? <div className="p-5"><EmptyState title="No staff match" /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Staff</th><th>Unit</th><th>Roles and extra permissions</th><th>Status</th><th /></tr></thead>
                            <tbody>
                                {staff.data.map((s) => {
                                    const extra = s.permissions.filter((p) => !s.from_roles.includes(p));
                                    return (
                                        <tr key={s.id}>
                                            <td><span className="font-semibold">{s.name}</span>{s.is_me && <Badge tone="gold" className="ml-2">You</Badge>}<span className="block text-xs text-muted">{s.staff_no}</span></td>
                                            <td className="text-sm">{s.unit || '—'}</td>
                                            <td>
                                                <div className="flex flex-wrap gap-1">
                                                    {s.roles.length === 0 && extra.length === 0 && <span className="text-sm text-muted">No access</span>}
                                                    {s.roles.map((r) => <Badge key={r} tone={tone(r)}>{label[r] || r}</Badge>)}
                                                    {extra.map((p) => <Badge key={p} tone="grey">{permLabel[p] || p}</Badge>)}
                                                </div>
                                            </td>
                                            <td><Badge status={s.status}>{sentence(s.status)}</Badge></td>
                                            <td className="text-right"><Button size="sm" variant="secondary" icon={KeyRound} onClick={() => setEditing(s)}>Edit access</Button></td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={staff} /></div>
            </Panel>

            {editing && <AccessDialog member={editing} roles={roles} permissionGroups={permissionGroups} canGrantSuperOnly={canGrantSuperOnly} onClose={() => setEditing(null)} />}
        </PortalLayout>
    );
}
