import { Link } from '@inertiajs/react';
import clsx from 'clsx';
import { ArrowRight, ChevronLeft, ChevronRight } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { formatNaira } from '@/lib/format';
import { FormStatus } from './Catalogue';

const card = 'rounded-[22px] border border-sand bg-white p-6 sm:p-7';

/** Programmes on the form, by faculty; each links to its public page when it has one. */
function ProgrammeList({ sessionName, school, fees }) {
    const groups = [];
    for (const programme of school.programmes || []) {
        const last = groups[groups.length - 1];
        if (!last || last.faculty !== programme.faculty) groups.push({ faculty: programme.faculty, programmes: [programme] });
        else last.programmes.push(programme);
    }

    return (
        <section className={card} aria-labelledby="programmes">
            <h2 id="programmes" className="text-2xl font-semibold text-forest-950 sm:text-[28px]">{school.open ? 'Programmes accepting applicants' : 'Programmes on this form'}</h2>
            <p className="mt-1 text-[15px] text-muted">
                {school.open
                    ? `Open for the ${sessionName || 'current'} session. You choose one after you start the application.`
                    : 'This form is closed, so none of these programmes are accepting applicants.'}
            </p>
            {groups.length === 0 ? (
                <p className="mt-4 rounded-2xl bg-cream px-5 py-4 text-[15px] text-muted">No programme has been opened for this form yet.</p>
            ) : groups.map((group) => (
                <div key={group.faculty || 'programmes'} className="mt-5 overflow-hidden rounded-2xl border border-sand">
                    {group.faculty && <p className="bg-forest-50 px-5 py-2.5 text-[15px] font-semibold text-forest-900">{group.faculty}</p>}
                    <ul className="divide-y divide-sand">
                        {group.programmes.map((p) => {
                            const f = p.slug ? fees?.[p.slug] : null;
                            const facts = [p.department, p.duration && `${p.duration} year${p.duration === 1 ? '' : 's'}`, p.mode, f?.school_fees != null && `school fees from ${formatNaira(f.school_fees)} a session`].filter(Boolean).join(' · ');
                            const body = (
                                <>
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-base font-semibold text-ink">{p.name}</span>
                                        <span className="block text-sm text-muted">{facts}</span>
                                    </span>
                                    <span className={clsx('hidden shrink-0 rounded-full px-3 py-1 text-xs font-semibold sm:inline-flex', school.open ? 'bg-forest-50 text-forest-900' : 'bg-cream text-muted ring-1 ring-sand')}>
                                        {school.open ? 'Accepting' : 'Closed'}
                                    </span>
                                    {p.slug && <ChevronRight className="size-5 shrink-0 text-forest-800" aria-hidden />}
                                </>
                            );
                            return (
                                <li key={p.code}>
                                    {p.slug ? (
                                        <Link href={`/programmes/${p.slug}`} className="flex min-h-16 items-center gap-4 px-5 py-3.5 hover:bg-cream/60" aria-label={`${p.name}: requirements and fees`}>{body}</Link>
                                    ) : <div className="flex min-h-16 items-center gap-4 px-5 py-3.5">{body}</div>}
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </section>
    );
}

export default function School({ sessionName, school, programmeFees = {}, applicationFee }) {
    const start = `/apply/register?school=${school.slug}`;

    return (
        <PublicLayout
            title={school.name}
            description={school.summary || `${school.name}: application form and programmes.`}
            action={school.open ? { label: 'Start this application', href: start } : { label: 'All application forms', href: '/apply/schools', tone: 'green' }}
        >
            <nav aria-label="Breadcrumb" className="mb-4 text-sm">
                <Link href="/apply/schools" className="inline-flex min-h-11 items-center gap-1 font-medium text-forest-800 hover:underline">
                    <ChevronLeft className="size-4" aria-hidden /> All application forms
                </Link>
            </nav>

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                <div className="space-y-6">
                    <section className={card}>
                        <p className="text-sm font-semibold text-forest-800">{school.kind_label}{school.within ? ` · ${school.within}` : ''}</p>
                        <h1 className="mt-1 text-[28px] leading-tight font-semibold text-forest-950 sm:text-[42px]">{school.name}</h1>
                        <p className="mt-1 text-[15px] text-muted">{school.audience}</p>
                        {school.summary && <p className="mt-4 text-base leading-relaxed text-ink/90 sm:text-lg">{school.summary}</p>}
                    </section>

                    <ProgrammeList sessionName={sessionName} school={school} fees={programmeFees} />

                    {school.children?.length > 0 && (
                        <section className={card} aria-labelledby="within">
                            <h2 id="within" className="text-2xl font-semibold text-forest-950">Schools and institutions</h2>
                            <ul className="mt-4 divide-y divide-sand overflow-hidden rounded-2xl border border-sand">
                                {school.children.map((child) => (
                                    <li key={child.slug}>
                                        <Link href={`/apply/schools/${child.slug}`} className="flex min-h-16 items-center justify-between gap-3 px-5 py-3.5 hover:bg-cream/60">
                                            <span>
                                                <span className="block text-sm font-semibold text-forest-800">{child.kind_label}</span>
                                                <span className="block font-semibold text-ink">{child.name}</span>
                                            </span>
                                            <FormStatus form={child} />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>

                <aside className="space-y-6 lg:sticky lg:top-6">
                    <section className="rounded-[22px] bg-forest-900 p-6 text-white" aria-labelledby="status">
                        <p className="text-sm text-forest-100/85">{sessionName ? `${sessionName} session` : 'Current session'}</p>
                        <h2 id="status" className="mt-1 text-2xl font-semibold">{school.open ? 'Applications are open' : school.window?.state === 'upcoming' ? 'Opening soon' : 'Applications are closed'}</h2>
                        {(school.opens_on || school.closes_on) && (
                            <p className="mt-2 text-[15px] text-forest-100/90">
                                {school.opens_on && <>Opens {school.opens_on}. </>}
                                {school.closes_on && <>Closes at the end of {school.closes_on}.</>}
                            </p>
                        )}
                        {applicationFee !== null && applicationFee !== undefined && (
                            <p className="mt-4 rounded-xl bg-white/10 px-4 py-2.5 text-[15px]"><strong className="text-gold-300">Application form: {formatNaira(applicationFee)}</strong> paid online</p>
                        )}
                        {school.open ? (
                            <Link href={start} className="mt-5 flex min-h-12 items-center justify-center gap-2 rounded-[14px] bg-mustard px-6 font-semibold text-mustard-ink hover:brightness-95">
                                Start this application <ArrowRight className="size-4" aria-hidden />
                            </Link>
                        ) : (
                            <p className="mt-4 text-[15px] text-forest-100/90">This form is not accepting applications. Check again when the next exercise opens.</p>
                        )}
                        <p className="mt-4 text-[15px] text-forest-100/90">Already started? <Link href="/apply/login" className="font-semibold text-gold-300 underline underline-offset-2">Sign in</Link></p>
                    </section>

                    {school.modes?.length > 0 && (
                        <section className={card} aria-labelledby="who">
                            <h2 id="who" className="text-xl font-semibold text-forest-950">Who can apply</h2>
                            <ul className="mt-3 divide-y divide-sand">
                                {school.modes.map((mode) => (
                                    <li key={mode.value} className="py-3">
                                        <span className="block font-semibold text-ink">{mode.label}</span>
                                        <span className="text-sm text-muted">{mode.note}</span>
                                    </li>
                                ))}
                            </ul>
                            <Link href="/fees-and-how-to-apply" className="mt-2 inline-flex min-h-11 items-center gap-1 font-medium text-forest-800 hover:underline">Fees and how to apply <ArrowRight className="size-4" aria-hidden /></Link>
                        </section>
                    )}
                </aside>
            </div>
        </PublicLayout>
    );
}
