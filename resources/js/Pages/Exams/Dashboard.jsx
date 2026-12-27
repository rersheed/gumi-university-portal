import { Link } from '@inertiajs/react';
import clsx from 'clsx';
import { Badge, EmptyState, PageHeader, Panel, Stat } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { semesterName } from '@/lib/format';

export default function Dashboard({ session, myCourses, queue, limits }) {
    return (
        <PortalLayout title="Examinations">
            <PageHeader title="Examinations" description={`Score entry and approvals for ${session.name}. CA is out of ${limits.ca} and the examination out of ${limits.exam}.`} />

            {queue && (
                <div className="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {queue.hod !== null && <Stat label="Waiting for your approval as Head of Department" value={queue.hod} href="/exams/approvals?status=submitted" accent={queue.hod > 0} />}
                    {queue.dean !== null && <Stat label="Waiting for your approval as Dean" value={queue.dean} href="/exams/approvals?status=hod_approved" accent={queue.dean > 0} />}
                    {queue.publish !== null && <Stat label="Ready to publish" value={queue.publish} href="/exams/approvals?status=dean_approved" accent={queue.publish > 0} />}
                    <Stat label="Sheets published" value={`${queue.published} of ${queue.total}`} href="/exams/approvals?status=published" />
                </div>
            )}

            <h2 className="mb-3 text-xl font-semibold text-forest-950">My courses</h2>
            {myCourses.length === 0 ? (
                <EmptyState title="No courses assigned to you this session">Your Head of Department assigns courses under Lecturer allocation in the Staff portal.</EmptyState>
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {myCourses.map((c) => {
                        const pct = c.registered ? Math.round((c.scored / c.registered) * 100) : 0;
                        return (
                            <Link key={c.id} href={`/exams/sheets/${c.key ?? c.code}`} className="group block rounded-lg border border-line bg-white p-5 transition-colors hover:border-forest-600">
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <p className="font-serif text-xl font-semibold text-forest-950">{c.code}</p>
                                        <p className="text-sm text-muted">{c.title}</p>
                                    </div>
                                    <Badge status={c.status}>{c.status_label}</Badge>
                                </div>
                                <div className="mt-4">
                                    <div className="flex justify-between text-xs text-muted"><span>{c.scored} of {c.registered} students scored</span><span>{semesterName(c.semester)}, {c.units} units</span></div>
                                    <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-paper">
                                        <div className={clsx('h-full rounded-full', pct === 100 ? 'bg-forest-600' : 'bg-gold-400')} style={{ width: `${pct}%` }} />
                                    </div>
                                </div>
                                {c.return_comment && <p className="mt-3 rounded bg-torch-50 px-3 py-2 text-sm text-torch-700">Returned: {c.return_comment}</p>}
                            </Link>
                        );
                    })}
                </div>
            )}
        </PortalLayout>
    );
}
