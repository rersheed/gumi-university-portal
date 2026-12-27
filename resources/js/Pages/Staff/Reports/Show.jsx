import { Link, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import { Button, EmptyState, PageHeader, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money } from '@/lib/format';

const labels = {
    faculty: 'Faculty', department: 'Department', programme: 'Programme', level: 'Level', status: 'Student status', student_type: 'Student type',
    state: 'State of origin', gender: 'Sex', session: 'Session', semester: 'Semester', purpose: 'Fee type', invoice_status: 'Invoice status',
    date_from: 'Paid from', date_to: 'Paid to', group_by: 'Group by', units_flag: 'Units',
};

const fixed = {
    level: [100, 200, 300, 400, 500, 600, 700, 800, 900].map((l) => ({ id: l, name: `${l} level` })),
    status: ['active', 'deferred', 'suspended', 'withdrawn', 'graduated'].map((s) => ({ id: s, name: s[0].toUpperCase() + s.slice(1) })),
    student_type: [{ id: 'new', name: 'New students' }, { id: 'returning', name: 'Returning students' }],
    gender: [{ id: 'male', name: 'Male' }, { id: 'female', name: 'Female' }],
    semester: [{ id: 1, name: 'First' }, { id: 2, name: 'Second' }],
    group_by: ['level', 'state', 'lga', 'gender', 'faculty', 'department', 'programme', 'entry_session', 'status'].map((g) => ({ id: g, name: g.replace('_', ' ').replace(/^./, (c) => c.toUpperCase()) })),
    units_flag: [{ id: 'below', name: 'Below minimum only' }, { id: 'above', name: 'Above maximum only' }],
};

export default function Show({ title, description, filterKeys, filters, options, columns, rows, total }) {
    const [f, setF] = useState(filters);
    const apply = (next) => router.get(window.location.pathname, Object.fromEntries(Object.entries(next).filter(([, v]) => v !== '' && v != null)), { preserveState: true, preserveScroll: true });
    const set = (k, v) => { const next = { ...f, [k]: v }; setF(next); apply(next); };
    const qs = new URLSearchParams(Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v != null))).toString();

    return (
        <PortalLayout title={title} wide>
            <PageHeader back={{ href: '/staff/reports', label: 'Reports' }} title={title} description={description}
                actions={total > 0 && <Button icon={Download} as="a" href={`${window.location.pathname}/export${qs ? `?${qs}` : ''}`}>Download CSV ({total.toLocaleString()} rows)</Button>} />
            <Panel className="mb-6">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {filterKeys.map((k) => {
                        if (k === 'date_from' || k === 'date_to') {
                            return (
                                <label key={k} className="text-sm"><span className="mb-1 block font-medium">{labels[k]}</span>
                                    <input type="date" className="field-input" value={f[k] || ''} onChange={(e) => set(k, e.target.value)} /></label>
                            );
                        }
                        const list = options[k] || fixed[k] || [];
                        return (
                            <label key={k} className="text-sm"><span className="mb-1 block font-medium">{labels[k]}</span>
                                <select className="field-input" value={f[k] ?? ''} onChange={(e) => set(k, e.target.value)}>
                                    {!['session', 'group_by'].includes(k) && <option value="">Any</option>}
                                    {list.map((o) => <option key={o.id} value={o.id}>{o.name}</option>)}
                                </select>
                            </label>
                        );
                    })}
                </div>
            </Panel>
            {rows.length === 0 ? <EmptyState title="Nothing matches these filters" /> : (
                <Panel padded={false} title={`${total.toLocaleString()} rows`} description={total > rows.length ? `Showing the first ${rows.length}. Download the CSV for all of them.` : undefined}>
                    <div className="px-5">
                        <Table>
                            <thead><tr>{columns.map(([c, label, num]) => <th key={c} className={num ? 'num' : ''}>{label}</th>)}</tr></thead>
                            <tbody>
                                {rows.map((r, i) => (
                                    <tr key={i} className={r[0] === 'Total' ? 'font-semibold [&>td]:border-t-2 [&>td]:border-forest-800' : ''}>
                                        {r.map((v, j) => <td key={j} className={columns[j]?.[2] ? 'num' : 'text-sm'}>{columns[j]?.[3] === 'money' ? money(v) : (v ?? '—')}</td>)}
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                </Panel>
            )}
        </PortalLayout>
    );
}
