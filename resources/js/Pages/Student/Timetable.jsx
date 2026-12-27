import { Printer } from 'lucide-react';
import { Alert, Button, EmptyState, PageHeader, Panel, Tabs } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import PrintLayout from '@/Layouts/PrintLayout';
import { semesterName } from '@/lib/format';

function Slip({ entries }) {
    return (
        <table className="ledger">
            <thead><tr><th>Date</th><th>Time</th><th>Course</th><th>Venue</th><th>Mode</th></tr></thead>
            <tbody>
                {entries.map((e) => (
                    <tr key={e.code}>
                        <td className="whitespace-nowrap">{e.date}</td>
                        <td className="whitespace-nowrap tabular-nums">{e.time}</td>
                        <td><span className="font-semibold">{e.code}</span> {e.title}</td>
                        <td>{e.venue}</td>
                        <td>{e.mode}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

export default function Timetable({ print, session, semester, student, entries, unscheduled, verifyUrl }) {
    if (print) {
        return (
            <PrintLayout title="Exam schedule slip" docTitle={`Examination schedule, ${session}, ${semesterName(semester).toLowerCase()}`} backHref={`/student/exams/timetable?semester=${semester}`} verifyUrl={verifyUrl}>
                <div className="mb-6 flex items-start gap-6">
                    <dl className="grid flex-1 grid-cols-[8rem_1fr] gap-y-1 text-sm">
                        <dt className="text-muted">Name</dt><dd className="font-semibold">{student.name}</dd>
                        <dt className="text-muted">Matric number</dt><dd className="font-semibold">{student.matric_no}</dd>
                        <dt className="text-muted">Programme</dt><dd>{student.programme}, {student.level} level</dd>
                    </dl>
                    <div className="flex h-28 w-24 shrink-0 items-center justify-center border border-line bg-paper text-xs text-muted">
                        {student.photo_url ? <img src={student.photo_url} alt="" className="size-full object-cover" /> : 'Photo'}
                    </div>
                </div>
                <Slip entries={entries} />
                <p className="mt-6 text-xs text-muted">Bring this slip, your examination card and your ID card to every paper. CBT candidates should arrive 30 minutes early for verification.</p>
            </PrintLayout>
        );
    }

    return (
        <PortalLayout title="Exam timetable">
            <PageHeader
                title="Exam timetable"
                description={`Your papers for ${session}. This is the old portal's CBT schedule slip.`}
                actions={entries.length > 0 && <Button variant="secondary" icon={Printer} href={`/student/exams/timetable?semester=${semester}&print=1`}>Print schedule slip</Button>}
            />
            <Tabs current={semester} items={[1, 2].map((s) => ({ value: s, label: semesterName(s), href: `/student/exams/timetable?semester=${s}` }))} />
            {unscheduled > 0 && <Alert className="mb-5">{unscheduled} of your registered courses are not on the timetable yet. Check again later.</Alert>}
            {entries.length === 0 ? <EmptyState title="No papers scheduled yet">The Examinations office publishes the timetable before exams begin.</EmptyState> : (
                <Panel padded={false}><div className="overflow-x-auto px-5"><Slip entries={entries} /></div></Panel>
            )}
        </PortalLayout>
    );
}
