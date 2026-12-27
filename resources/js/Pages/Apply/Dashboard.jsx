import { Link, useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { Check, Circle, CircleAlert, Clock, CreditCard, Lock, Printer, Send } from 'lucide-react';
import { Alert, Avatar, Badge, Button, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date, money, sentence } from '@/lib/format';

const statusText = {
    draft: 'Not yet submitted',
    submitted: 'Submitted, waiting for screening',
    under_review: 'Under screening',
    admitted: 'Offered admission',
    not_admitted: 'Not offered admission',
    accepted: 'Admission accepted',
};

function PayButton({ purpose, children, variant = 'gold' }) {
    const form = useForm({});
    return (
        <Button variant={variant} icon={CreditCard} loading={form.processing} onClick={() => form.post(`/apply/pay/${purpose}`)}>
            {children}
        </Button>
    );
}

function LetterButton({ locked, size }) {
    return locked ? (
        <Button size={size} variant="secondary" icon={Lock} disabled title="Pay the acceptance fee first">Admission letter</Button>
    ) : (
        <Button size={size} variant="secondary" href="/apply/admission-letter" icon={Printer}>Admission letter</Button>
    );
}

function Offer({ applicant, paid, acceptanceDue, student }) {
    const accept = useForm({});

    if (applicant.status === 'accepted') {
        return (
            <Panel tone="green">
                {student?.matric_no ? (
                    <>
                        <p className="text-sm text-muted">Your matric number</p>
                        <p className="mt-1 font-serif text-4xl font-semibold text-forest-950">{student.matric_no}</p>
                        <p className="mt-3 max-w-xl text-sm">Sign in to the Student portal with this matric number and your current password to register courses.</p>
                    </>
                ) : (
                    <>
                        <p className="text-sm text-muted">Offer accepted. Your matric number is issued after you pay school fees.</p>
                        <p className="mt-1 font-serif text-2xl font-semibold text-forest-950">Sign in with {student?.login}</p>
                        <p className="mt-3 max-w-xl text-sm">
                            Use your application number (or email) and your current password in the Student portal, then pay your school fees.
                            Your matric number appears there as soon as the payment is confirmed.
                        </p>
                    </>
                )}
                <div className="mt-4 flex flex-wrap gap-2">
                    <Button href="/student/login">Go to the Student portal</Button>
                    <LetterButton locked={acceptanceDue} />
                </div>
            </Panel>
        );
    }

    return (
        <section className="overflow-hidden rounded-lg border border-gold-400 bg-white">
            <div className="bg-gold-400 px-5 py-4 text-forest-950">
                <p className="text-sm font-medium">Congratulations, {applicant.full_name.split(' ').slice(1, 2)}.</p>
                <h2 className="mt-1 text-2xl font-semibold">You have been offered admission</h2>
            </div>
            <div className="space-y-5 p-5">
                <p className="font-serif text-xl text-forest-950">{applicant.admitted_programme}</p>
                <ol className="space-y-3 text-sm">
                    <li className="flex items-center gap-3">
                        {!acceptanceDue ? <Check className="size-5 text-forest-700" aria-hidden /> : <Circle className="size-5 text-muted" aria-hidden />}
                        <span className="flex-1">Pay the acceptance fee</span>
                        {paid.acceptance ? <Badge status="paid">Paid</Badge> : acceptanceDue ? <PayButton purpose="acceptance">Pay acceptance fee</PayButton> : <Badge>Not required</Badge>}
                    </li>
                    <li className="flex items-center gap-3">
                        {!acceptanceDue ? <Check className="size-5 text-forest-700" aria-hidden /> : <Lock className="size-5 text-muted" aria-hidden />}
                        <span className="flex-1">Download your admission letter{acceptanceDue && <span className="block text-xs text-muted">Available once the acceptance fee is paid</span>}</span>
                        <LetterButton size="sm" locked={acceptanceDue} />
                    </li>
                    <li className="flex items-center gap-3">
                        <Circle className="size-5 text-muted" aria-hidden />
                        <span className="flex-1">Accept the offer<span className="block text-xs text-muted">Then pay school fees in the Student portal to receive your matric number</span></span>
                        <Button size="sm" disabled={acceptanceDue} loading={accept.processing} onClick={() => accept.post('/apply/accept')}>
                            Accept offer
                        </Button>
                    </li>
                </ol>
            </div>
        </section>
    );
}

export default function Dashboard({ applicant, missing, paid, invoices, stages, acceptanceDue, student, deadline = null }) {
    const isDraft = applicant.status === 'draft';
    const offered = ['admitted', 'accepted'].includes(applicant.status);

    return (
        <PortalLayout title="Application">
            <div className="mb-6 flex flex-wrap items-center gap-4">
                <Avatar src={applicant.photo_url} initials={applicant.full_name.slice(0, 1)} size="lg" />
                <div className="min-w-0 flex-1">
                    <h1 className="text-2xl font-semibold text-forest-950 sm:text-3xl">{applicant.full_name}</h1>
                    <p className="text-sm text-muted">
                        {applicant.application_no}, {applicant.entry_mode === 'PG' ? 'postgraduate' : applicant.entry_mode} applicant for {applicant.session}
                    </p>
                </div>
                <Badge status={applicant.status} className="text-sm">{statusText[applicant.status]}</Badge>
            </div>

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div className="space-y-6">
                    {offered && <Offer applicant={applicant} paid={paid} acceptanceDue={acceptanceDue} student={student} />}

                    {applicant.status === 'not_admitted' && (
                        <Alert tone="red" title="You were not offered admission this time">
                            {stages.find((s) => s.decision === 'rejected')?.comment || 'Contact the Admissions Office if you have questions.'}
                        </Alert>
                    )}

                    {isDraft && deadline?.closed && <Alert tone="red" title="The application form is closed">{deadline.closed}</Alert>}
                    {isDraft && !deadline?.closed && deadline?.closes_on && (
                        <Alert tone={deadline.days_left <= 3 ? 'red' : 'gold'} title={`Submit by ${deadline.closes_on}`}>
                            {deadline.days_left === 0 ? 'Today is the last day to submit your application.' : `${deadline.days_left} day${deadline.days_left === 1 ? '' : 's'} left. The form closes at the end of ${deadline.closes_on}.`}
                        </Alert>
                    )}

                    {isDraft && (
                        <Panel title="Finish your application" description="Complete each item, then submit. You can save and come back at any time.">
                            {!paid.application && (
                                <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-md bg-gold-50 p-4">
                                    <p className="text-sm">Start by paying the application fee. You can fill the form before or after paying.</p>
                                    <PayButton purpose="application">Pay application fee</PayButton>
                                </div>
                            )}
                            {missing.length > 0 ? (
                                <ul className="space-y-2">
                                    {missing.map((m) => (
                                        <li key={m} className="flex items-start gap-2 text-sm">
                                            <CircleAlert className="mt-0.5 size-4 shrink-0 text-gold-500" aria-hidden /> {m}
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className="text-sm text-forest-800">Everything is in place. Preview the whole application, accept the statements, then submit.</p>
                            )}
                            <div className="mt-5 flex flex-wrap gap-2">
                                <Button variant="secondary" href="/apply/details">Edit form</Button>
                                {missing.length > 0 ? (
                                    <Button icon={Send} disabled>Preview and submit</Button>
                                ) : (
                                    <Button icon={Send} href="/apply/preview">Preview and submit</Button>
                                )}
                            </div>
                        </Panel>
                    )}

                    {!isDraft && (
                        <Panel title="Screening progress" actions={
                            <div className="flex flex-wrap gap-2">
                                <Button size="sm" variant="secondary" href="/apply/acknowledgement" icon={Printer}>Acknowledgement slip</Button>
                                <Button size="sm" variant="secondary" href="/apply/application-form" icon={Printer}>Application form</Button>
                            </div>
                        }>
                            <ol className="relative space-y-6 border-l-2 border-line pl-6">
                                <li>
                                    <span className="absolute -left-[0.6rem] flex size-[1.1rem] items-center justify-center rounded-full bg-forest-700 text-white"><Check className="size-3" /></span>
                                    <p className="font-semibold">Application submitted</p>
                                </li>
                                {stages.map((s) => (
                                    <li key={s.key} className="relative">
                                        <span
                                            className={clsx(
                                                'absolute -left-[1.85rem] flex size-[1.1rem] items-center justify-center rounded-full',
                                                s.decision === 'approved' ? 'bg-forest-700 text-white' : s.decision === 'rejected' ? 'bg-torch-600 text-white' : s.decision === 'query' ? 'bg-gold-400' : 'border-2 border-line bg-white',
                                            )}
                                        >
                                            {s.decision === 'approved' && <Check className="size-3" />}
                                        </span>
                                        <p className={clsx('font-semibold', !s.decision && 'text-muted')}>{s.label}</p>
                                        <p className="text-sm text-muted">
                                            {s.decision ? `${sentence(s.decision)} on ${date(s.at, { day: 'numeric', month: 'long', year: 'numeric' })}` : <span className="inline-flex items-center gap-1"><Clock className="size-3.5" /> Waiting</span>}
                                        </p>
                                        {s.comment && <p className="mt-1 rounded bg-gold-50 px-3 py-2 text-sm">{s.comment}</p>}
                                    </li>
                                ))}
                            </ol>
                        </Panel>
                    )}
                </div>

                <aside className="space-y-6">
                    <Panel title="Your application">
                        <dl className="space-y-3 text-sm">
                            <div><dt className="text-muted">Programme applied for</dt><dd className="font-medium">{applicant.programme || 'Not chosen yet'}</dd></div>
                            {applicant.jamb_no && <div><dt className="text-muted">JAMB number</dt><dd className="font-medium">{applicant.jamb_no}</dd></div>}
                            {applicant.jamb_score && <div><dt className="text-muted">JAMB score</dt><dd className="font-medium">{applicant.jamb_score}</dd></div>}
                            <div><dt className="text-muted">Email</dt><dd className="font-medium break-all">{applicant.email}</dd></div>
                        </dl>
                    </Panel>
                    <Panel title="Payments" padded={invoices.length === 0}>
                        {invoices.length === 0 ? (
                            <p className="text-sm text-muted">No payments yet.</p>
                        ) : (
                            <ul className="divide-y divide-line">
                                {invoices.map((i) => (
                                    <li key={i.reference} className="flex items-center justify-between gap-2 px-5 py-3 text-sm">
                                        <span>
                                            <span className="block font-medium">{i.purpose_label}</span>
                                            <span className="text-xs text-muted">{money(i.amount)}</span>
                                        </span>
                                        {i.status === 'paid' ? (
                                            <Link href={`/pay/${i.reference}/receipt`} className="text-xs font-semibold text-forest-800 hover:underline">Receipt</Link>
                                        ) : (
                                            <Badge status={i.status}>{sentence(i.status)}</Badge>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </aside>
            </div>
        </PortalLayout>
    );
}
