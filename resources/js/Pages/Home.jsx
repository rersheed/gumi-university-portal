import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpenCheck, FileCheck2, IdCard, Sheet } from 'lucide-react';
import { Crest } from '@/Layouts/Brand';

/** Inertia links only work on this host; the admissions site may be another one, which needs a plain link. */
const SmartLink = ({ href, ...props }) => (/^https?:\/\//.test(href) ? <a href={href} {...props} /> : <Link href={href} {...props} />);
import { date } from '@/lib/format';

const doors = [
    {
        name: 'Admissions',
        who: 'Applicants',
        what: 'Choose a programme, upload your certificates, follow screening and accept your offer.',
        href: '/apply',
        icon: FileCheck2,
    },
    {
        name: 'Student portal',
        who: 'Students',
        what: 'Pay school fees, register courses, print your exam card, and see your results and CGPA. ',
        href: '/student',
        icon: BookOpenCheck,
    },
    {
        name: 'Staff portal',
        who: 'All staff',
        what: 'Your record and leave, plus screening, student records, fees and setup for your role.',
        href: '/staff',
        icon: IdCard,
    },
    {
        name: 'Examinations',
        who: 'Lecturers and examiners',
        what: 'Enter assessment and exam scores, move result sheets through the Head of Department and Dean, and publish results.',
        href: '/exams',
        icon: Sheet,
    },
];

export default function Home({ session, announcements, keyDates = [], applyHref = '/apply/schools', publicLinks = { programmes: '/programmes', fees: '/fees-and-how-to-apply', contact: '/contact' } }) {
    const { university } = usePage().props;
    const portals = doors.map((d) => (d.name === 'Admissions' ? { ...d, href: applyHref } : d));

    return (
        <>
            <Head title="Portals" />
            <div className="min-h-screen bg-paper">
                <section className="relative overflow-hidden bg-forest-900 text-white">
                    <svg className="pointer-events-none absolute -top-32 -right-32 size-[40rem] text-white/[0.045]" viewBox="0 0 200 200" aria-hidden>
                        {[98, 84, 70, 56, 42].map((r) => <circle key={r} cx="100" cy="100" r={r} fill="none" stroke="currentColor" strokeWidth="1" />)}
                    </svg>
                    <div className="relative mx-auto max-w-6xl px-5 pt-10 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
                        <div className="flex items-center gap-4">
                            <Crest size="lg" />
                            <p className="text-sm text-forest-100/80">
                                {university.demo ? 'Sample portals' : 'Official portals'}
                                {session && <> for the <span className="font-semibold text-white">{session.name}</span> session</>}
                            </p>
                        </div>
                        <h1 className="mt-10 max-w-4xl text-5xl leading-[1.05] font-semibold sm:text-6xl">{university.name}</h1>
                        <div className="mt-6 flex items-center gap-4">
                            <span className="h-1 w-14 rounded bg-gold-400" aria-hidden />
                            <p className="font-serif text-lg text-forest-100/90 italic sm:text-xl">{university.motto || university.institute}</p>
                        </div>
                    </div>
                </section>

                <section className="relative mx-auto -mt-10 max-w-6xl px-5 sm:px-8">
                    {session?.admission_open && (
                        <SmartLink
                            href={applyHref}
                            className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-gold-400 px-5 py-4 text-forest-950 shadow-sm hover:bg-gold-300"
                        >
                            <span className="font-semibold">{university.demo ? `Sample application form, ${session.name} session` : `Applications for ${session.name} are open.`}</span>
                            <span className="inline-flex items-center gap-1 text-sm font-semibold">
                                See which forms are open <ArrowRight className="size-4" aria-hidden />
                            </span>
                        </SmartLink>
                    )}

                    <nav aria-label="Portals" className="overflow-hidden rounded-lg border border-line bg-white shadow-sm">
                        <ul className="divide-y divide-line">
                            {portals.map((d) => (
                                <li key={d.href}>
                                    <SmartLink href={d.href} className="group grid items-center gap-x-6 gap-y-1 px-5 py-6 transition-colors hover:bg-forest-50 sm:grid-cols-[3rem_14rem_1fr_auto] sm:px-8">
                                        <span className="hidden size-12 items-center justify-center rounded-full bg-forest-50 text-forest-800 group-hover:bg-white sm:inline-flex">
                                            <d.icon className="size-5" aria-hidden />
                                        </span>
                                        <span>
                                            <span className="block font-serif text-2xl font-semibold text-forest-950">{d.name}</span>
                                            <span className="text-sm text-muted">For {d.who.toLowerCase()}</span>
                                        </span>
                                        <span className="max-w-xl text-sm leading-relaxed text-ink/80">{d.what}</span>
                                        <span className="mt-2 inline-flex items-center rounded-md border border-forest-800/20 px-3 py-1.5 text-sm font-semibold text-forest-800 group-hover:border-forest-800 group-hover:bg-white sm:mt-0">
                                            Sign in
                                        </span>
                                    </SmartLink>
                                </li>
                            ))}
                        </ul>
                    </nav>

                    {/* Thinking of applying? The public admissions pages. */}
                    <nav aria-label="About admissions" className="mt-4 grid gap-3 sm:grid-cols-3">
                        {[
                            [publicLinks.programmes, 'Programmes', 'Requirements, duration and fees for each programme'],
                            [publicLinks.fees, 'Fees and how to apply', 'Every fee and every step to admission'],
                            [publicLinks.contact, 'Contact', 'Offices, office hours and common questions'],
                        ].map(([href, name, text]) => (
                            // Plain links: these pages are on the admissions site, which may be another host.
                            <a key={href} href={href} className="group flex min-h-16 items-center justify-between gap-3 rounded-lg border border-line bg-white px-5 py-4 hover:border-forest-600">
                                <span>
                                    <span className="block font-semibold text-forest-950">{name}</span>
                                    <span className="block text-sm text-muted">{text}</span>
                                </span>
                                <ArrowRight className="size-5 shrink-0 text-forest-800" aria-hidden />
                            </a>
                        ))}
                    </nav>

                    {keyDates.length > 0 && (
                        <section className="mt-6 rounded-lg border border-line bg-white p-5 sm:p-6" aria-labelledby="key-dates">
                            <h2 id="key-dates" className="text-xl font-semibold text-forest-950">Key dates</h2>
                            <ul className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                {keyDates.map((d) => (
                                    <li key={d.title} className="border-l-4 border-gold-400 pl-3">
                                        <span className="block text-sm text-muted">{d.starts_on}{d.ends_on && d.ends_on !== d.starts_on ? ` – ${d.ends_on}` : ''}</span>
                                        <span className="block font-medium text-forest-950">{d.title}</span>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </section>

                {announcements?.length > 0 && (
                    <section className="mx-auto max-w-6xl px-5 py-12 sm:px-8">
                        <h2 className="text-2xl font-semibold text-forest-950">Notices</h2>
                        <div className="mt-4 grid gap-6 md:grid-cols-3">
                            {announcements.map((a) => (
                                <article key={a.id} className="border-t-2 border-forest-800 pt-3">
                                    <p className="text-xs text-muted">{date(a.published_at)}</p>
                                    <h3 className="mt-1 text-lg font-semibold text-forest-950">{a.title}</h3>
                                    <p className="mt-1 line-clamp-3 text-sm text-ink/80">{a.body}</p>
                                </article>
                            ))}
                        </div>
                    </section>
                )}

                <footer className="mx-auto max-w-6xl px-5 py-10 text-sm text-muted sm:px-8">
                    <p>
                        {university.name}, {university.address}. For help with these portals, email{' '}
                        <a href={`mailto:${university.email}`} className="font-medium text-forest-800 hover:underline">{university.email}</a> or contact the ICT unit.
                    </p>
                </footer>
            </div>
        </>
    );
}
