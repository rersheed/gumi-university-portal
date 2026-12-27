import { Link, router } from '@inertiajs/react';
import clsx from 'clsx';
import { EmptyState, PageHeader, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { publicKey } from '@/lib/format';

const Bar = ({ value }) => (
    <span className="flex items-center gap-2">
        <span className="h-2 w-28 overflow-hidden rounded-full bg-paper"><span className={clsx('block h-full rounded-full', value >= 3.5 ? 'bg-forest-600' : value >= 2.5 ? 'bg-gold-400' : 'bg-torch-600')} style={{ width: `${(value / 5) * 100}%` }} /></span>
        <span className="tabular-nums">{value.toFixed(2)}</span>
    </span>
);

export default function Evaluations({ session, sessions, courses, detail }) {
    return (
        <PortalLayout title="Course evaluations">
            <PageHeader title="Course evaluations" description="What students said about each course, on a 1 to 5 scale. Individual responses are never shown."
                actions={<select className="field-input max-w-[10rem]" value={publicKey(session.name)} onChange={(e) => router.get('/exams/evaluations', { session: e.target.value })} aria-label="Session">{sessions.map((s) => <option key={s.id} value={publicKey(s.name)}>{s.name}</option>)}</select>} />
            {courses.length === 0 ? <EmptyState title="No evaluations for this session" /> : (
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
                    <Panel padded={false}>
                        <div className="px-5">
                            <Table>
                                <thead><tr><th>Course</th><th>Lecturers</th><th className="num">Responses</th><th>Average</th></tr></thead>
                                <tbody>
                                    {courses.map((c) => (
                                        <tr key={c.id}>
                                            <td><Link href={`/exams/evaluations?session=${publicKey(session.name)}&course=${c.code}`} preserveScroll className="font-semibold text-forest-900 hover:underline">{c.code}</Link><span className="block text-xs text-muted">{c.title}</span></td>
                                            <td className="text-sm">{c.lecturers.join(', ') || '—'}</td>
                                            <td className="num">{c.responses} of {c.registered}</td>
                                            <td><Bar value={c.average} /></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        </div>
                    </Panel>
                    {detail && (
                        <Panel title={`${detail.course.code} in detail`} description={detail.course.title}>
                            <ul className="space-y-3 text-sm">{detail.averages.map((a) => <li key={a.question}><p>{a.question}</p><Bar value={a.average} /></li>)}</ul>
                            {detail.comments.length > 0 && (
                                <>
                                    <p className="mt-6 mb-2 text-sm font-semibold">Comments</p>
                                    <ul className="space-y-2 text-sm">{detail.comments.map((c, i) => <li key={i} className="rounded bg-paper px-3 py-2">{c}</li>)}</ul>
                                </>
                            )}
                        </Panel>
                    )}
                </div>
            )}
        </PortalLayout>
    );
}
