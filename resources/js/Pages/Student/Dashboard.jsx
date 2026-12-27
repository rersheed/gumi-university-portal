import { Link } from '@inertiajs/react';
import { BookOpenCheck, CreditCard, GraduationCap, Printer } from 'lucide-react';
import { Alert, Avatar, Badge, Button, Panel, Stat } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date, gpa } from '@/lib/format';

/** A small hand-drawn line of CGPA across semesters, on the 0–5 scale. */
function Trend({ history }) {
    if (history.length < 2) return null;
    const w = 320, h = 96, pad = 8;
    const x = (i) => pad + (i * (w - pad * 2)) / (history.length - 1);
    // Zoom to the student's range (never below 0) so small changes are visible.
    const lo = Math.max(0, Math.floor(Math.min(...history.flatMap((p) => [p.gpa, p.cgpa])) - 0.5));
    const y = (v) => h - pad - ((v - lo) / (5 - lo)) * (h - pad * 2);
    const line = (key) => history.map((p, i) => `${i ? 'L' : 'M'}${x(i)},${y(p[key])}`).join(' ');
    return (
        <figure className="mt-4">
            <svg viewBox={`0 0 ${w} ${h}`} className="h-24 w-full" role="img" aria-label="GPA and CGPA by semester">
                {[1, 2, 3, 4, 5].filter((g) => g > lo).map((g) => (
                    <g key={g}>
                        <line x1={pad + 14} x2={w - pad} y1={y(g)} y2={y(g)} stroke="var(--color-line)" strokeDasharray="2 4" />
                        <text x={pad} y={y(g) + 3} fontSize="9" fill="var(--color-muted)">{g}.0</text>
                    </g>
                ))}
                <path d={line('gpa')} fill="none" stroke="var(--color-gold-500)" strokeWidth="2" />
                <path d={line('cgpa')} fill="none" stroke="var(--color-forest-800)" strokeWidth="2.5" />
                {history.map((p, i) => <circle key={i} cx={x(i)} cy={y(p.cgpa)} r="3" fill="var(--color-forest-800)" />)}
            </svg>
            <figcaption className="mt-1 flex gap-4 text-xs text-muted">
                <span className="inline-flex items-center gap-1.5"><span className="h-0.5 w-4 bg-forest-800" /> CGPA</span>
                <span className="inline-flex items-center gap-1.5"><span className="h-0.5 w-4 bg-gold-500" /> Semester GPA</span>
            </figcaption>
        </figure>
    );
}

export default function Dashboard({ student, feesPaid, registration, standing, history, announcements }) {
    const current = registration.semester === 2 ? registration.second : registration.first;

    let next;
    if (student.status !== 'active') next = { tone: 'red', text: `Your status is ${student.status}. Contact the Registry.` };
    else if (!feesPaid) next = { tone: 'gold', text: student.matric_pending ? 'Pay your school fees to receive your matric number and unlock course registration.' : 'Pay your school fees for this session to unlock course registration.', action: <Button variant="gold" href="/student/fees" icon={CreditCard}>Pay school fees</Button> };
    else if (!current && registration.open) next = { tone: 'gold', text: 'Your fees are paid. Register your courses for this semester.', action: <Button href="/student/courses" icon={BookOpenCheck}>Register courses</Button> };

    return (
        <PortalLayout title="Dashboard">
            <section className="mb-6 flex flex-wrap items-center gap-4 rounded-lg bg-forest-900 p-5 text-white sm:gap-5 sm:p-6">
                <Avatar src={student.photo_url} initials={student.name.slice(0, 1)} size="lg" className="ring-4 ring-white/15 sm:size-24 sm:text-2xl" />
                <div className="min-w-0 flex-1">
                    <p className="text-sm text-forest-100/80">Welcome back, {student.first_name}</p>
                    {student.matric_pending ? (
                        <>
                            <h1 className="mt-1 text-xl font-semibold sm:text-3xl">Matric number pending</h1>
                            <p className="text-xs text-forest-100/80">Issued when your school fees are paid. Until then, sign in with {student.matric_no}.</p>
                        </>
                    ) : (
                        <h1 className="mt-1 text-xl font-semibold break-words sm:text-3xl">{student.matric_no}</h1>
                    )}
                    <p className="mt-1 text-sm text-forest-100/90">{student.programme}, {student.level} level</p>
                    <p className="text-xs text-forest-100/70">{student.department}, {student.faculty}</p>
                </div>
                {standing && (
                    <div className="flex w-full items-baseline justify-between rounded-md bg-white/10 px-5 py-3 sm:block sm:w-auto sm:text-right">
                        <p className="text-xs text-forest-100/80">CGPA</p>
                        <p className="font-serif text-4xl font-semibold text-gold-300 tabular-nums">{gpa(standing.cgpa)}</p>
                        <p className="text-xs text-forest-100/80">out of 5.00</p>
                    </div>
                )}
            </section>

            {next && (
                <Alert tone={next.tone} className="mb-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <span>{next.text}</span>
                        {next.action}
                    </div>
                </Alert>
            )}

            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Stat label="School fees" value={feesPaid ? 'Paid' : 'Not paid'} note="This session" href="/student/fees" accent={!feesPaid} />
                <Stat label="First semester" value={registration.first ? `${registration.first.units} units` : '—'} note={registration.first ? `${registration.first.courses} courses registered` : 'Not registered'} href="/student/courses?semester=1" />
                <Stat label="Second semester" value={registration.second ? `${registration.second.units} units` : '—'} note={registration.second ? `${registration.second.courses} courses registered` : 'Not registered'} href="/student/courses?semester=2" />
                <Stat label="Units earned" value={standing?.ctce ?? 0} note={standing ? standing.remark : 'No published results yet'} href="/student/results" />
            </div>

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <Panel
                    title="Academic standing"
                    actions={<Button size="sm" variant="secondary" href="/student/results" icon={GraduationCap}>All results</Button>}
                >
                    {standing ? (
                        <>
                            <div className="flex flex-wrap items-center gap-3">
                                <Badge status={standing.remark}>{standing.remark}</Badge>
                                {standing.carryovers.length > 0 && <span className="text-sm text-muted">Carry-overs: {standing.carryovers.join(', ')}</span>}
                            </div>
                            <Trend history={history} />
                        </>
                    ) : (
                        <p className="text-sm text-muted">Your results will appear here once the University publishes them.</p>
                    )}
                    {feesPaid && current && (
                        <div className="mt-5 flex flex-wrap gap-2 border-t border-line pt-4">
                            <Button size="sm" variant="secondary" href="/student/courses/form" icon={Printer}>Course form</Button>
                            <Button size="sm" variant="secondary" href="/student/exam-card" icon={Printer}>Examination card</Button>
                        </div>
                    )}
                </Panel>

                <Panel title="Notices">
                    {announcements.length === 0 ? (
                        <p className="text-sm text-muted">No notices right now.</p>
                    ) : (
                        <ul className="space-y-4">
                            {announcements.map((a) => (
                                <li key={a.id}>
                                    <p className="text-xs text-muted">{date(a.published_at)}</p>
                                    <p className="font-semibold text-forest-950">{a.title}</p>
                                    <p className="line-clamp-3 text-sm text-ink/80">{a.body}</p>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </PortalLayout>
    );
}
