import { Printer } from 'lucide-react';
import { Badge, Button, EmptyState, PageHeader, Panel, Stat, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { gpa, number, semesterName } from '@/lib/format';

export function SemesterTable({ s, showScores = true }) {
    return (
        <Table>
            <thead>
                <tr>
                    <th className="w-28">Code</th><th>Title</th><th className="num">Units</th>
                    {showScores && <><th className="num">CA</th><th className="num">Exam</th></>}
                    <th className="num">Total</th><th className="num">Grade</th><th className="num">Points</th>
                </tr>
            </thead>
            <tbody>
                {s.courses.map((c) => (
                    <tr key={c.code}>
                        <td className="font-semibold">{c.code}</td>
                        <td>{c.title}</td>
                        <td className="num">{c.units}</td>
                        {showScores && <><td className="num">{number(c.ca)}</td><td className="num">{number(c.exam)}</td></>}
                        <td className="num">{number(c.total)}</td>
                        <td className={`num font-semibold ${c.grade === 'F' ? 'text-torch-600' : ''}`}>{c.grade}</td>
                        <td className="num">{c.units * c.point}</td>
                    </tr>
                ))}
            </tbody>
        </Table>
    );
}

export function SemesterSummary({ summary }) {
    if (!summary) return null;
    return (
        <dl className="mt-4 grid grid-cols-2 gap-x-6 gap-y-2 rounded-md bg-paper px-4 py-3 text-sm sm:grid-cols-4">
            <div><dt className="text-xs text-muted">Units registered</dt><dd className="font-semibold tabular-nums">{summary.tcr} (cumulative {summary.ctcr})</dd></div>
            <div><dt className="text-xs text-muted">Units earned</dt><dd className="font-semibold tabular-nums">{summary.tce} (cumulative {summary.ctce})</dd></div>
            <div><dt className="text-xs text-muted">GPA</dt><dd className="font-serif text-lg font-semibold text-forest-950 tabular-nums">{gpa(summary.gpa)}</dd></div>
            <div><dt className="text-xs text-muted">CGPA</dt><dd className="font-serif text-lg font-semibold text-forest-950 tabular-nums">{gpa(summary.cgpa)}</dd></div>
        </dl>
    );
}

export default function Results({ semesters, overall }) {
    return (
        <PortalLayout title="Results">
            <PageHeader
                title="Results"
                description="Only results approved by the Head of Department, the Dean and the Examinations unit appear here."
                actions={semesters.length > 0 && <Button variant="secondary" href="/student/results/statement" icon={Printer}>Statement of result</Button>}
            />

            {overall && (
                <div className="mb-6 grid gap-4 sm:grid-cols-3">
                    <Stat label="Cumulative GPA" value={gpa(overall.cgpa)} note={`On a 5.00 scale, ${overall.class}`} accent />
                    <Stat label="Units earned" value={overall.units} />
                    <Stat label="Standing" value={<Badge status={overall.remark} className="align-middle text-sm">{overall.remark}</Badge>} note={overall.carryovers.length ? `Carry-overs: ${overall.carryovers.join(', ')}` : 'No outstanding courses'} />
                </div>
            )}

            {semesters.length === 0 ? (
                <EmptyState title="No published results yet">Results appear here after they are approved and published. Check back after the examination period.</EmptyState>
            ) : (
                <div className="space-y-6">
                    {[...semesters].reverse().map((s) => (
                        <Panel key={`${s.session}-${s.semester}`} title={`${s.session}, ${semesterName(s.semester).toLowerCase()}`} description={s.level ? `${s.level} level` : undefined}>
                            <SemesterTable s={s} />
                            <SemesterSummary summary={s.summary} />
                        </Panel>
                    ))}
                </div>
            )}
        </PortalLayout>
    );
}
