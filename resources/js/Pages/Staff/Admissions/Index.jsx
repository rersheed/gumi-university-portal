import { Link, router } from '@inertiajs/react';
import clsx from 'clsx';
import { Badge, EmptyState, PageHeader, Pagination, Panel, SearchBox, Table, Tabs } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { publicKey, sentence } from '@/lib/format';

export default function Index({ applicants, counts, filters, programmes, stages, myStages = [] }) {
    const q = (patch) => `/staff/admissions?${new URLSearchParams(Object.fromEntries(Object.entries({ ...filters, ...patch }).filter(([, v]) => v))).toString()}`;
    const mine = myStages.map((s) => stages[s]).join(', ');

    return (
        <PortalLayout title="Admissions screening">
            <PageHeader
                title="Admissions screening"
                description={`O'level, A-level and other-upload checks run side by side, then the admission decision.${mine ? ` You can decide: ${mine}.` : ' You can view applications but not decide any check.'}`}
            />
            <Tabs
                current={filters.status}
                items={[
                    ...(myStages.length ? [{ value: 'mine', label: 'Waiting for me', count: counts.mine, href: q({ status: 'mine', page: null }) }] : []),
                    { value: 'pending', label: 'All awaiting screening', count: counts.pending, href: q({ status: 'pending', page: null }) },
                    { value: 'admitted', label: 'Admitted', count: counts.admitted, href: q({ status: 'admitted', page: null }) },
                    { value: 'not_admitted', label: 'Not admitted', count: counts.not_admitted, href: q({ status: 'not_admitted', page: null }) },
                    { value: 'draft', label: 'Not submitted', count: counts.draft, href: q({ status: 'draft', page: null }) },
                ]}
            />
            <Panel padded={false}>
                <div className="flex flex-wrap gap-3 border-b border-line px-5 py-3">
                    <SearchBox value={filters.search} placeholder="Name or application number" extra={{ status: filters.status, programme: filters.programme }} />
                    <select className="field-input max-w-xs" value={filters.programme || ''} onChange={(e) => router.get('/staff/admissions', { ...filters, programme: e.target.value || undefined }, { preserveState: true })} aria-label="Programme">
                        <option value="">All programmes</option>
                        {programmes.map((p) => <option key={p.id} value={p.code}>{p.award} {p.name}</option>)}
                    </select>
                </div>
                {applicants.data.length === 0 ? (
                    <div className="p-5"><EmptyState title={filters.status === 'mine' ? 'Nothing is waiting for you' : 'No applications here'}>Try another tab or clear the search.</EmptyState></div>
                ) : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Applicant</th><th>Programme</th><th>Open checks</th><th>Status</th></tr></thead>
                            <tbody>
                                {applicants.data.map((a) => (
                                    <tr key={a.id}>
                                        <td>
                                            <Link href={`/staff/admissions/${publicKey(a.application_no)}`} className="font-semibold text-forest-900 hover:underline">{a.name}</Link>
                                            <span className="block text-xs text-muted">{a.application_no}</span>
                                        </td>
                                        <td className="text-sm">{a.programme || '—'}</td>
                                        <td>
                                            <div className="flex flex-wrap gap-1">
                                                {a.open.length === 0 && <span className="text-sm text-muted">—</span>}
                                                {a.open.map((s) => (
                                                    <Badge key={s} tone={a.for_me.includes(s) ? 'gold' : 'grey'} className={clsx(a.for_me.includes(s) && 'ring-1 ring-gold-500')}>
                                                        {stages[s]}{a.for_me.includes(s) ? ' (you)' : ''}
                                                    </Badge>
                                                ))}
                                            </div>
                                        </td>
                                        <td><Badge status={a.status}>{sentence(a.status)}</Badge></td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={applicants} /></div>
            </Panel>
        </PortalLayout>
    );
}
