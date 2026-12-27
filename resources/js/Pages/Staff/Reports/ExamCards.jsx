import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronLeft, Printer } from 'lucide-react';
import QrCode from '@/Components/QrCode';
import { Button } from '@/Components/ui';
import { semesterName } from '@/lib/format';

/** Many exam cards in one print run, one per page. */
export default function ExamCards({ session, semester, cards }) {
    const { university } = usePage().props;
    return (
        <>
            <Head title="Class exam cards" />
            <div className="min-h-screen bg-paper py-6 print:bg-white print:py-0">
                <div className="no-print mx-auto mb-4 flex max-w-[52rem] items-center justify-between px-4">
                    <Link href="/staff/reports" className="inline-flex items-center gap-1 text-sm font-medium text-forest-800"><ChevronLeft className="size-4" /> Reports</Link>
                    <span className="text-sm text-muted">{cards.length} cards</span>
                    <Button icon={Printer} onClick={() => window.print()} disabled={!cards.length}>Print all</Button>
                </div>
                {cards.length === 0 && <p className="text-center text-sm text-muted">No students in this class have registered courses for this semester.</p>}
                {cards.map((c) => (
                    <article key={c.matric_no} className="print-sheet mx-auto mb-6 max-w-[52rem] break-after-page border border-line bg-white px-10 py-8 shadow-sm">
                        <header className="flex items-center gap-4 border-b-2 border-forest-800 pb-4">
                            <img src="/images/logo.png" alt="" className="h-16 w-auto" />
                            <div className="flex-1 text-center">
                                <p className="font-serif text-xl font-semibold tracking-wide text-forest-900 uppercase">{university.name}</p>
                                <p className="font-serif text-sm">Examination card, {session}, {semesterName(semester).toLowerCase()}</p>
                            </div>
                            <QrCode value={c.verifyUrl} size={72} />
                        </header>
                        <div className="mt-5 flex items-start gap-6">
                            <dl className="grid flex-1 grid-cols-[8rem_1fr] gap-y-1 text-sm">
                                <dt className="text-muted">Name</dt><dd className="font-semibold">{c.name}</dd>
                                <dt className="text-muted">Matric number</dt><dd className="font-semibold">{c.matric_no}</dd>
                                <dt className="text-muted">Programme</dt><dd>{c.programme}, {c.level} level</dd>
                                <dt className="text-muted">Department</dt><dd>{c.department}</dd>
                            </dl>
                            <div className="flex h-28 w-24 shrink-0 items-center justify-center border border-line bg-paper text-xs text-muted">{c.photo_url ? <img src={c.photo_url} alt="" className="size-full object-cover" /> : 'Photo'}</div>
                        </div>
                        <table className="ledger mt-5 text-[13px]">
                            <thead><tr><th className="w-8">#</th><th className="w-24">Code</th><th>Title</th><th className="num w-12">Units</th><th className="w-32">Invigilator's sign</th></tr></thead>
                            <tbody>{c.courses.map((r, i) => <tr key={r.code}><td>{i + 1}</td><td className="font-semibold">{r.code}</td><td>{r.title}</td><td className="num">{r.units}</td><td /></tr>)}</tbody>
                        </table>
                        <div className="mt-10 grid grid-cols-2 gap-10 text-center text-xs"><p className="border-t border-ink pt-1">Head of Examinations</p><p className="border-t border-ink pt-1">Head of Department</p></div>
                    </article>
                ))}
            </div>
        </>
    );
}
