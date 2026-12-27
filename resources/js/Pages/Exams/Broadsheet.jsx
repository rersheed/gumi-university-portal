import { router, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { Printer } from 'lucide-react';
import { Alert, Button, EmptyState, PageHeader, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { gpa, publicKey, semesterName } from '@/lib/format';

export default function Broadsheet({ programmes, sessions, filters, programmeName, sessionName, students, courses }) {
    const { levels = [] } = usePage().props;
    const go = (patch) => router.get('/exams/broadsheet', { ...filters, ...patch }, { preserveState: true });
    const anyPending = students.some((s) => s.pending);

    return (
        <PortalLayout title="Broadsheet" wide>
            <div className="no-print">
                <PageHeader
                    title="Broadsheet"
                    description="Every student's scores in every course for a programme, level and semester, with GPA and CGPA, for the examiners' board."
                    actions={students.length > 0 && <Button variant="secondary" icon={Printer} onClick={() => window.print()}>Print</Button>}
                />
                <div className="mb-5 flex flex-wrap gap-3">
                    <select className="field-input max-w-xs" value={filters.programme || ''} onChange={(e) => go({ programme: e.target.value })} aria-label="Programme">
                        {programmes.map((p) => <option key={p.code} value={p.code}>{p.name}</option>)}
                    </select>
                    <select className="field-input max-w-[9rem]" value={filters.level} onChange={(e) => go({ level: e.target.value })} aria-label="Level">
                        {levels.map((l) => <option key={l} value={l}>{l} level</option>)}
                    </select>
                    <select className="field-input max-w-[11rem]" value={filters.semester} onChange={(e) => go({ semester: e.target.value })} aria-label="Semester">
                        <option value={1}>First semester</option><option value={2}>Second semester</option>
                    </select>
                    <select className="field-input max-w-[9rem]" value={filters.session} onChange={(e) => go({ session: e.target.value })} aria-label="Session">
                        {sessions.map((s) => <option key={s.id} value={publicKey(s.name)}>{s.name}</option>)}
                    </select>
                </div>
            </div>

            {students.length === 0 ? (
                <EmptyState title="No students registered for this selection">Pick another programme, level or semester.</EmptyState>
            ) : (
                <>
                    {anyPending && <Alert className="no-print mb-4">Rows marked with a dot include results that are not yet published. Their GPA is provisional.</Alert>}
                    <Panel padded={false}>
                        <div className="border-b border-line px-5 py-3">
                            <p className="font-serif text-lg font-semibold text-forest-950">{programmeName}, {filters.level} level</p>
                            <p className="text-sm text-muted">{sessionName}, {semesterName(filters.semester).toLowerCase()}, {students.length} students</p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="ledger text-xs">
                                <thead>
                                    <tr>
                                        <th className="sticky left-0 z-10 bg-white pl-5">Matric number</th>
                                        <th>Name</th>
                                        {courses.map((c) => <th key={c.id} className="num whitespace-nowrap">{c.code}<span className="block font-normal text-muted">{c.units}u</span></th>)}
                                        <th className="num">TCR</th><th className="num">TCE</th><th className="num">TGP</th><th className="num">GPA</th><th className="num pr-5">CGPA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {students.map((s) => (
                                        <tr key={s.matric_no}>
                                            <td className="sticky left-0 bg-white pl-5 font-semibold whitespace-nowrap tabular-nums">
                                                {s.matric_no}{s.pending && <span className="ml-1 inline-block size-1.5 rounded-full bg-gold-500 align-middle" title="Includes unpublished results" />}
                                            </td>
                                            <td className="whitespace-nowrap">{s.name}</td>
                                            {courses.map((c) => {
                                                const cell = s.cells[c.id];
                                                if (cell === undefined) return <td key={c.id} className="num text-line">·</td>;
                                                if (!cell || cell.grade === null) return <td key={c.id} className="num text-muted">—</td>;
                                                return <td key={c.id} className={clsx('num whitespace-nowrap', cell.grade === 'F' && 'font-semibold text-torch-600')}>{Math.round(cell.total)}{cell.grade}</td>;
                                            })}
                                            <td className="num">{s.tcr}</td><td className="num">{s.tce}</td><td className="num">{s.tgp}</td>
                                            <td className="num font-semibold">{gpa(s.gpa)}</td>
                                            <td className="num pr-5 font-serif text-sm font-semibold text-forest-900">{gpa(s.cgpa)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Panel>
                </>
            )}
        </PortalLayout>
    );
}
