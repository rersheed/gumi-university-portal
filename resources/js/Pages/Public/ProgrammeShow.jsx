import { Link } from '@inertiajs/react';
import clsx from 'clsx';
import { ArrowRight, ChevronLeft, Mail, Printer } from 'lucide-react';
import { useState } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';
import { formatNaira } from '@/lib/format';
import { MODE_LABELS, modesText, years } from './shared';

const card = 'rounded-[22px] border border-sand bg-white p-6 sm:p-7';

function Fact({ label, value, note, highlight }) {
    if (value === null || value === undefined || value === '') return null;
    return (
        <div className={clsx('rounded-2xl border p-4', highlight ? 'border-mustard/40 bg-gold-soft' : 'border-sand bg-white')}>
            <p className={clsx('text-sm', highlight ? 'text-gold-ink' : 'text-muted')}>{label}</p>
            <p className="mt-0.5 text-xl font-semibold text-ink">{value}</p>
            {note && <p className={clsx('text-xs', highlight ? 'text-gold-ink' : 'text-muted')}>{note}</p>}
        </div>
    );
}

/** Entry requirements, with a tab per route when there is more than one (e.g. UTME and Direct Entry). */
function Requirements({ p }) {
    const tabs = p.entry_modes.filter((m) => ['UTME', 'DE', 'PG', 'DIPLOMA'].includes(m));
    const [tab, setTab] = useState(tabs[0]);
    const boxes = tab === 'UTME'
        ? [["O'level", p.olevel_requirements], ['UTME subjects', p.utme_subjects]]
        : tab === 'DE'
            ? [["O'level", p.olevel_requirements], ['Direct Entry', p.de_requirements]]
            : [["O'level", p.olevel_requirements], ['Qualifications', p.de_requirements]];
    const shown = boxes.filter(([, text]) => text);
    if (!p.olevel_requirements && !p.utme_subjects && !p.de_requirements) return null;

    return (
        <section className={card} aria-labelledby="req">
            <h2 id="req" className="text-2xl font-semibold text-forest-950">Entry requirements</h2>
            {tabs.length > 1 && (
                <div className="mt-4 flex gap-2" role="tablist">
                    {tabs.map((m) => (
                        <button key={m} type="button" role="tab" aria-selected={tab === m} onClick={() => setTab(m)}
                            className={clsx('min-h-11 rounded-full border px-5 text-[15px] font-medium', tab === m ? 'border-forest-900 bg-forest-900 text-white' : 'border-sand text-ink hover:bg-cream')}>
                            {MODE_LABELS[m] || m}
                        </button>
                    ))}
                </div>
            )}
            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                {shown.map(([label, text]) => (
                    <div key={label} className="rounded-2xl bg-cream p-4">
                        <p className="text-sm font-semibold text-forest-900">{label}</p>
                        <p className="mt-1 text-[15px] leading-relaxed whitespace-pre-line">{text}</p>
                    </div>
                ))}
            </div>
            {tab === 'UTME' && <p className="mt-4 text-[15px] font-medium">Sheikh Abubakar Gumi University must be your first choice on JAMB.</p>}
            <p className="mt-2 text-sm text-muted">The department updates this page each session.</p>
        </section>
    );
}

function Costs({ p, session }) {
    const f = p.fees;
    const rows = [
        ['Application (screening) form', 'When you apply', f.application, f.application],
        ['Acceptance fee', 'Once, after admission', f.acceptance, f.acceptance],
        ['School fees', 'Every session', f.school_fees.indigene, f.school_fees.non_indigene, true],
    ].filter(([, , a, b]) => a !== null || b !== null);
    if (!rows.length) return null;

    return (
        <section className={card} aria-labelledby="costs">
            <h2 id="costs" className="text-2xl font-semibold text-forest-950">What it costs</h2>
            <p className="mt-1 text-sm text-muted">{session ? `${session} session, ` : ''}set by the Bursary. Hostel accommodation is optional and paid separately.</p>
            <div className="mt-4 overflow-x-auto">
                <table className="w-full min-w-[34rem] text-left text-[15px]">
                    <thead>
                        <tr className="border-b border-sand text-sm text-muted">
                            <th className="py-2 pr-4 font-medium">Fee</th>
                            <th className="py-2 pr-4 font-medium">When</th>
                            <th className="py-2 pr-4 text-right font-medium">Kaduna indigene</th>
                            <th className="py-2 text-right font-medium">Other states</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-sand">
                        {rows.map(([name, when, a, b, bold]) => (
                            <tr key={name} className={clsx(bold && 'font-semibold')}>
                                <td className="py-3 pr-4">{name}</td>
                                <td className="py-3 pr-4 text-muted">{when}</td>
                                <td className="py-3 pr-4 text-right tabular-nums">{formatNaira(a) ?? 'Set by the Bursary'}</td>
                                <td className="py-3 text-right tabular-nums">{formatNaira(b) ?? 'Set by the Bursary'}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

export default function ProgrammeShow({ programme: p, similar, session, registerHref = '/apply/register' }) {
    const steps = ['Create your account and pay the application form fee', 'Fill the form and upload your documents', 'Follow screening in your account', 'Accept your offer and pay the acceptance fee'];

    return (
        <PublicLayout
            title={p.display_name}
            description={p.summary || `${p.display_name}: requirements, duration and fees.`}
            action={{ label: 'Apply for this programme', href: registerHref, tone: 'green' }}
        >
            <nav aria-label="Breadcrumb" className="mb-4 text-sm text-muted">
                <Link href="/programmes" className="inline-flex min-h-11 items-center gap-1 font-medium text-forest-800 hover:underline sm:hidden"><ChevronLeft className="size-4" aria-hidden />{p.faculty.name}</Link>
                <ol className="hidden flex-wrap items-center gap-1.5 sm:flex">
                    <li><Link href="/programmes" className="text-forest-800 hover:underline">Programmes</Link></li>
                    <li aria-hidden>/</li>
                    <li><Link href={`/programmes?faculty=${p.faculty.id}`} className="text-forest-800 hover:underline">{p.faculty.name}</Link></li>
                    <li aria-hidden>/</li>
                    <li aria-current="page" className="text-ink">{p.display_name}</li>
                </ol>
            </nav>

            <section className={clsx(card, 'mb-6')}>
                <p className="text-sm font-semibold text-forest-800">{p.faculty.name}{p.department?.name ? ` · ${p.department.name}` : ''}</p>
                <h1 className="mt-1 text-[28px] leading-tight font-semibold text-forest-950 sm:text-[42px]">{p.display_name}</h1>
                {p.summary && <p className="mt-3 max-w-3xl text-base leading-relaxed text-ink/90 sm:text-lg">{p.summary}</p>}
                <div className="mt-5 hidden flex-wrap gap-3 sm:flex">
                    <Link href={registerHref} className="inline-flex min-h-12 items-center rounded-[14px] bg-forest-800 px-6 font-semibold text-white hover:bg-forest-700">Apply for this programme</Link>
                    <button type="button" onClick={() => window.print()} className="inline-flex min-h-12 items-center gap-2 rounded-[14px] border border-sand px-5 font-semibold text-ink hover:bg-cream"><Printer className="size-5" aria-hidden />Print this page</button>
                </div>
                <div className="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-5">
                    <Fact label="Duration" value={years(p.duration_years)} />
                    <Fact label={p.entry_modes.includes('UTME') ? 'JAMB cut-off' : 'Entry'} value={p.entry_modes.includes('UTME') ? (p.utme_cutoff ?? 'Set by department') : modesText(p.entry_modes)} />
                    {p.entry_modes.includes('UTME') && <Fact label="Entry" value={modesText(p.entry_modes)} />}
                    <Fact label="Application form" value={formatNaira(p.fees.application)} note="once" highlight />
                    <Fact label="School fees from" value={formatNaira(p.fees.school_fees.indigene)} note="a session" />
                </div>
            </section>

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">
                <div className="space-y-6">
                    <Requirements p={p} />
                    <Costs p={p} session={session} />
                    {p.study_topics.length > 0 && (
                        <section className={card} aria-labelledby="topics">
                            <h2 id="topics" className="text-2xl font-semibold text-forest-950">What you'll study</h2>
                            <ul className="mt-4 flex flex-wrap gap-2">
                                {p.study_topics.map((t) => <li key={t} className="rounded-full bg-forest-50 px-4 py-2 text-[15px] font-medium text-forest-900">{t}</li>)}
                            </ul>
                        </section>
                    )}
                </div>

                <aside className="space-y-6">
                    <section className="rounded-[22px] bg-forest-900 p-6 text-white" aria-labelledby="how">
                        <h2 id="how" className="text-xl font-semibold">How to apply</h2>
                        <ol className="mt-4 space-y-3">
                            {steps.map((s, i) => (
                                <li key={s} className="flex gap-3 text-[15px] text-forest-50">
                                    <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-mustard font-semibold text-mustard-ink">{i + 1}</span>
                                    <span className="pt-1">{s}</span>
                                </li>
                            ))}
                        </ol>
                        <Link href="/fees-and-how-to-apply" className="mt-5 inline-flex min-h-11 items-center gap-1 font-semibold text-gold-300 hover:underline">See every step <ArrowRight className="size-4" aria-hidden /></Link>
                    </section>

                    <section className={card} aria-labelledby="ask">
                        <h2 id="ask" className="text-xl font-semibold text-forest-950">Questions about this course?</h2>
                        {p.department?.name && <p className="mt-2 text-[15px]">{p.department.name}</p>}
                        {p.department?.public_email && (
                            <a href={`mailto:${p.department.public_email}`} className="mt-1 inline-flex min-h-11 items-center gap-2 font-medium text-forest-800 hover:underline"><Mail className="size-4" aria-hidden />{p.department.public_email}</a>
                        )}
                        <p className="mt-2"><Link href="/contact" className="inline-flex min-h-11 items-center font-medium text-forest-800 hover:underline">Contact the Admissions office</Link></p>
                    </section>

                    {similar.length > 0 && (
                        <section className={card} aria-labelledby="similar">
                            <h2 id="similar" className="text-xl font-semibold text-forest-950">Similar programmes</h2>
                            <ul className="mt-3 divide-y divide-sand">
                                {similar.map((s) => (
                                    <li key={s.slug}>
                                        <Link href={`/programmes/${s.slug}`} className="flex min-h-12 items-center justify-between gap-2 py-2 font-medium text-forest-900 hover:underline">
                                            {s.display_name}<span className="text-sm font-normal text-muted">{years(s.duration_years)}</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </aside>
            </div>
        </PublicLayout>
    );
}
