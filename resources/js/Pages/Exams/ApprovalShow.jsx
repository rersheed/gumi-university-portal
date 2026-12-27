import { router, useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { useState } from 'react';
import { Alert, Badge, Button, Dialog, PageHeader, Panel, Stat, Table, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { number, semesterName } from '@/lib/format';

export default function ApprovalShow({ sheet, course, session, rows, stats, actions }) {
    const [returning, setReturning] = useState(false);
    const ret = useForm({ comment: '' });
    const maxBar = Math.max(1, ...Object.values(stats.distribution));

    return (
        <PortalLayout title={`${course.code} approval`}>
            <PageHeader
                back={{ href: '/exams/approvals', label: 'Approvals' }}
                title={`${course.code} ${course.title}`}
                description={`${course.department}, ${session}, ${semesterName(course.semester).toLowerCase()}. Entered by ${sheet.lecturer || 'unknown'}${sheet.submitted_at ? `, submitted ${sheet.submitted_at}` : ''}.`}
                actions={<Badge status={sheet.status} className="text-sm">{sheet.status_label}</Badge>}
            />

            {(actions.approve || actions.publish || actions.return) && (
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gold-400 bg-gold-50 px-5 py-4">
                    <p className="text-sm">Check the scores and grade spread, then record your decision.</p>
                    <div className="flex flex-wrap gap-2">
                        {actions.return && <Button variant="danger-ghost" onClick={() => setReturning(true)}>Return to lecturer</Button>}
                        {actions.approve && <Button onClick={() => confirm('Approve this score sheet?') && router.post(`/exams/approvals/${sheet.id}/approve`)}>{actions.approve_label}</Button>}
                        {actions.publish && <Button variant="gold" onClick={() => confirm('Publish these results? Students will see them immediately and GPAs will be recalculated.') && router.post(`/exams/approvals/${sheet.id}/publish`)}>Publish results</Button>}
                    </div>
                </div>
            )}
            {sheet.status === 'returned' && sheet.return_comment && <Alert tone="red" className="mb-6" title="Returned">{sheet.return_comment}</Alert>}

            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <Stat label="Students" value={stats.count} />
                <Stat label="Average" value={number(stats.average, 1)} />
                <Stat label="Highest" value={number(stats.highest)} />
                <Stat label="Lowest" value={number(stats.lowest)} />
                <Stat label="Pass rate" value={stats.pass_rate === null ? '—' : `${stats.pass_rate}%`} />
            </div>

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_16rem]">
                <Panel padded={false}>
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Matric number</th><th>Name</th><th className="num">CA</th><th className="num">Exam</th><th className="num">Total</th><th className="num">Grade</th></tr></thead>
                            <tbody>
                                {rows.map((r) => (
                                    <tr key={r.matric_no}>
                                        <td className="font-semibold tabular-nums">{r.matric_no}</td>
                                        <td className="text-sm">{r.name}</td>
                                        <td className="num">{number(r.ca)}</td>
                                        <td className="num">{number(r.exam)}</td>
                                        <td className="num font-semibold">{number(r.total)}</td>
                                        <td className={clsx('num font-serif font-semibold', r.grade === 'F' && 'text-torch-600')}>{r.grade}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                </Panel>
                <Panel title="Grade spread">
                    <div className="flex h-40 items-end gap-2">
                        {Object.entries(stats.distribution).map(([g, n]) => (
                            <div key={g} className="flex flex-1 flex-col items-center gap-1">
                                <span className="text-xs tabular-nums">{n}</span>
                                <div className={clsx('w-full rounded-t', g === 'F' ? 'bg-torch-600' : 'bg-forest-600')} style={{ height: `${(n / maxBar) * 110}px` }} />
                                <span className="font-serif text-sm font-semibold">{g}</span>
                            </div>
                        ))}
                    </div>
                </Panel>
            </div>

            <Dialog open={returning} onClose={() => setReturning(false)} title="Return to lecturer" footer={<><Button variant="secondary" onClick={() => setReturning(false)}>Cancel</Button><Button variant="danger" loading={ret.processing} onClick={() => ret.post(`/exams/approvals/${sheet.id}/return`, { onSuccess: () => setReturning(false) })}>Return sheet</Button></>}>
                <Textarea label="What needs correcting?" rows={4} value={ret.data.comment} onChange={(e) => ret.setData('comment', e.target.value)} error={ret.errors.comment} hint="The lecturer sees this message on their course." />
                {sheet.status === 'published' && <Alert tone="red" className="mt-4">This sheet is published. Returning it hides these results from students and recalculates their GPAs.</Alert>}
            </Dialog>
        </PortalLayout>
    );
}
