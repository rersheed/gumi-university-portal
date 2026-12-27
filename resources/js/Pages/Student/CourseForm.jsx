import PrintLayout from '@/Layouts/PrintLayout';
import { semesterName } from '@/lib/format';

export default function CourseForm({ title, isExamCard, session, student, semesters, printedAt, verifyUrl }) {
    const entries = Object.entries(semesters || {});
    const grand = entries.reduce((s, [, list]) => s + list.reduce((a, c) => a + c.units, 0), 0);

    return (
        <PrintLayout title={title} docTitle={`${title}, ${session} session`} backHref={isExamCard ? '/student' : '/student/courses'} verifyUrl={verifyUrl}>
            <div className="flex items-start gap-6">
                <dl className="grid flex-1 grid-cols-[8rem_1fr] gap-y-1 text-sm">
                    <dt className="text-muted">Name</dt><dd className="font-semibold">{student.name}</dd>
                    <dt className="text-muted">Matric number</dt><dd className="font-semibold">{student.matric_no}</dd>
                    <dt className="text-muted">Programme</dt><dd>{student.programme}</dd>
                    <dt className="text-muted">Department</dt><dd>{student.department}</dd>
                    <dt className="text-muted">Faculty</dt><dd>{student.faculty}</dd>
                    <dt className="text-muted">Level</dt><dd>{student.level}</dd>
                </dl>
                <div className="flex h-32 w-28 shrink-0 items-center justify-center border border-line bg-paper text-xs text-muted">
                    {student.photo_url ? <img src={student.photo_url} alt="" className="size-full object-cover" /> : 'Photo'}
                </div>
            </div>

            {entries.length === 0 && <p className="mt-8 text-sm text-muted">No courses registered for this session yet.</p>}

            {entries.map(([sem, list]) => (
                <section key={sem} className="mt-8 break-inside-avoid">
                    <h2 className="mb-2 text-base font-semibold text-forest-900">{semesterName(sem)}</h2>
                    <table className="ledger">
                        <thead>
                            <tr><th className="w-10">#</th><th className="w-28">Code</th><th>Title</th><th className="num w-16">Units</th>{isExamCard && <th className="w-36">Invigilator's sign</th>}</tr>
                        </thead>
                        <tbody>
                            {list.map((c, i) => (
                                <tr key={c.code}>
                                    <td>{i + 1}</td>
                                    <td className="font-semibold">{c.code}{c.carryover && <span className="ml-1 text-xs text-torch-600">(CO)</span>}</td>
                                    <td>{c.title}</td>
                                    <td className="num">{c.units}</td>
                                    {isExamCard && <td />}
                                </tr>
                            ))}
                        </tbody>
                        <tfoot><tr><td colSpan={3} className="text-right font-semibold">Semester total</td><td className="num font-semibold">{list.reduce((a, c) => a + c.units, 0)}</td>{isExamCard && <td />}</tr></tfoot>
                    </table>
                </section>
            ))}

            {entries.length > 0 && <p className="mt-4 text-right text-sm">Total for the session: <strong>{grand} units</strong></p>}

            <div className="mt-14 grid grid-cols-3 gap-8 text-center text-xs">
                {(isExamCard ? ["Student's signature", 'Head of Examinations', 'Head of Department'] : ["Student's signature", 'Programme coordinator', 'Head of Department']).map((s) => (
                    <p key={s} className="border-t border-ink pt-1">{s}</p>
                ))}
            </div>
            <p className="mt-8 text-xs text-muted">Printed {printedAt}. {isExamCard && 'Bring this card and your ID card to every examination.'}</p>
        </PrintLayout>
    );
}
