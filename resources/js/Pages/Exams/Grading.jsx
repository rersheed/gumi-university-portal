import { PageHeader, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

export default function Grading({ scale, classes, limits, probation }) {
    return (
        <PortalLayout title="Grading scale">
            <PageHeader title="Grading scale" description={`Results use the 5-point scale. Continuous assessment is out of ${limits.ca} and the examination out of ${limits.exam}.`} />
            <div className="grid gap-6 lg:grid-cols-2">
                <Panel title="Grades" padded={false}>
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Grade</th><th>Score range</th><th className="num">Grade points</th><th>Remark</th></tr></thead>
                            <tbody>{scale.map((s) => <tr key={s.grade}><td className="font-serif text-lg font-semibold">{s.grade}</td><td className="tabular-nums">{s.min_score}–{s.max_score}</td><td className="num">{s.point}</td><td>{s.remark}</td></tr>)}</tbody>
                        </Table>
                    </div>
                </Panel>
                <Panel title="Class of degree" padded={false}>
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>CGPA</th><th>Class</th></tr></thead>
                            <tbody>
                                {classes.map((c, i) => (
                                    <tr key={c.label}><td className="tabular-nums">{c.min.toFixed(2)}{i === 0 ? '–5.00' : `–${(classes[i - 1].min - 0.01).toFixed(2)}`}</td><td>{c.label}</td></tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                </Panel>
                <Panel title="How GPA is worked out" className="lg:col-span-2">
                    <div className="max-w-3xl space-y-2 text-sm leading-relaxed">
                        <p>Each course earns <em>units × grade points</em>. A semester's GPA is the total grade points divided by the total units registered that semester. CGPA does the same across every semester so far.</p>
                        <p>Failed courses count in both GPA and CGPA, and stay on the record as carry-overs until passed. Students with a CGPA below {probation.toFixed(2)} are placed on probation.</p>
                        <p>GPA and CGPA are truncated to two decimal places, so 3.499 is shown as 3.49. Results only count once the Examinations office publishes them.</p>
                    </div>
                </Panel>
            </div>
        </PortalLayout>
    );
}
