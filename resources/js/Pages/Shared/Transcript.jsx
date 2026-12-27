import PrintLayout from '@/Layouts/PrintLayout';
import { gpa, number, semesterName } from '@/lib/format';

export default function Transcript({ title, unofficial, student, semesters, overall, printedAt, backUrl, verifyUrl }) {
    return (
        <PrintLayout title={title} docTitle={title} backHref={backUrl || '/student/results'} watermark={unofficial ? 'UNOFFICIAL' : null} verifyUrl={verifyUrl}>
            <dl className="grid grid-cols-[9rem_1fr] gap-y-1 text-sm sm:grid-cols-[9rem_1fr_9rem_1fr]">
                <dt className="text-muted">Name</dt><dd className="font-semibold">{student.name}</dd>
                <dt className="text-muted">Matric number</dt><dd className="font-semibold">{student.matric_no}</dd>
                <dt className="text-muted">Programme</dt><dd>{student.programme}</dd>
                <dt className="text-muted">Department</dt><dd>{student.department}</dd>
                <dt className="text-muted">Faculty</dt><dd>{student.faculty}</dd>
                <dt className="text-muted">Current level</dt><dd>{student.level}</dd>
            </dl>

            {semesters.length === 0 && <p className="mt-8 text-sm text-muted">No published results.</p>}

            {semesters.map((s) => (
                <section key={`${s.session}-${s.semester}`} className="mt-7 break-inside-avoid">
                    <h2 className="mb-1.5 text-sm font-semibold text-forest-900">{s.session}, {semesterName(s.semester)}{s.level ? `, ${s.level} level` : ''}</h2>
                    <table className="ledger text-[13px]">
                        <thead><tr><th className="w-24">Code</th><th>Title</th><th className="num w-12">Units</th><th className="num w-14">Score</th><th className="num w-14">Grade</th><th className="num w-14">Points</th></tr></thead>
                        <tbody>
                            {s.courses.map((c) => (
                                <tr key={c.code}>
                                    <td className="font-semibold">{c.code}</td><td>{c.title}</td><td className="num">{c.units}</td>
                                    <td className="num">{number(c.total)}</td><td className="num font-semibold">{c.grade}</td><td className="num">{c.units * c.point}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {s.summary && (
                        <p className="mt-1.5 text-right text-xs">
                            TCR {s.summary.tcr}, TCE {s.summary.tce}, TGP {s.summary.tgp}, <strong>GPA {gpa(s.summary.gpa)}</strong>
                            <span className="mx-2 text-line">|</span>
                            CTCR {s.summary.ctcr}, CTCE {s.summary.ctce}, CTGP {s.summary.ctgp}, <strong>CGPA {gpa(s.summary.cgpa)}</strong>
                        </p>
                    )}
                </section>
            ))}

            {overall && (
                <div className="mt-8 flex flex-wrap items-end justify-between gap-4 border-t-2 border-forest-800 pt-4">
                    <div className="text-sm">
                        <p>Total units earned: <strong>{overall.units}</strong></p>
                        <p>Standing: <strong>{overall.remark}</strong>{overall.carryovers.length > 0 && ` (outstanding: ${overall.carryovers.join(', ')})`}</p>
                    </div>
                    <div className="text-right">
                        <p className="text-xs text-muted">Cumulative grade point average</p>
                        <p className="font-serif text-3xl font-semibold text-forest-950">{gpa(overall.cgpa)}</p>
                        <p className="text-sm">{overall.class}</p>
                    </div>
                </div>
            )}

            <div className="mt-10 text-xs text-muted">
                <p>Key: A 70–100 (5), B 60–69 (4), C 50–59 (3), D 45–49 (2), E 40–44 (1), F 0–39 (0). TCR units registered, TCE units earned, TGP grade points.</p>
                <p className="mt-1">Printed {printedAt}. {unofficial ? 'This statement is for information only. Official transcripts are issued by the Examinations office.' : ''}</p>
            </div>
            {!unofficial && (
                <div className="mt-12 text-sm">
                    <p className="w-56 border-t border-ink pt-1 font-semibold">Registrar</p>
                </div>
            )}
        </PrintLayout>
    );
}
