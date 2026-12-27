import { Head, Link, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { ArrowRight, ArrowUpRight, BookOpen, Check, Clock, MapPin, Menu, Microscope, Stethoscope, X } from 'lucide-react';
import { useId, useState } from 'react';
import { Crest } from '@/Layouts/Brand';

/** Eight-pointed star lattice, the geometry found in mosque doors and Kaduna's painted facades. */
function Lattice({ className, size = 88 }) {
    const id = useId();
    return (
        <svg className={clsx('pointer-events-none absolute inset-0 size-full', className)} aria-hidden>
            <defs>
                <pattern id={id} width={size} height={size} patternUnits="userSpaceOnUse">
                    <g transform={`scale(${size / 100})`} fill="none" stroke="currentColor" strokeWidth="1.4">
                        <path d="M50 0 100 50 50 100 0 50Z" />
                        <path d="M14.6 14.6H85.4V85.4H14.6Z" />
                        <path d="M0 0 14.6 14.6M100 0 85.4 14.6M0 100 14.6 85.4M100 100 85.4 85.4" />
                    </g>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill={`url(#${id})`} />
        </svg>
    );
}

/** A pointed arch window. The three in the hero follow the crest's three panels. */
function Arch({ icon: Icon, label, tone, height, delay }) {
    const id = useId();
    return (
        <figure className="rise flex flex-1 flex-col items-center" style={{ animationDelay: delay }}>
            <svg width="0" height="0" className="absolute" aria-hidden>
                <clipPath id={id} clipPathUnits="objectBoundingBox">
                    <path d="M0,1 V0.38 C0,0.2 0.28,0.12 0.5,0 C0.72,0.12 1,0.2 1,0.38 V1 Z" />
                </clipPath>
            </svg>
            <div className={clsx('relative w-full', tone.box)} style={{ height, clipPath: `url(#${id})` }}>
                <Lattice size={64} className={tone.line} />
                <div className={clsx('absolute inset-x-0 bottom-[22%] mx-auto flex size-20 items-center justify-center rounded-full sm:size-24', tone.disc)}>
                    <Icon className="size-9 sm:size-11" strokeWidth={1.6} aria-hidden />
                </div>
            </div>
            <figcaption className="mt-4 text-[15px] font-semibold text-forest-950">{label}</figcaption>
        </figure>
    );
}

const nav = [['#story', 'Our story'], ['#programmes', 'Programmes'], ['#progress', 'Progress'], ['#visit', 'Visit us']];

const story = [
    ['The name', 'Sheikh Abubakar Mahmud Gumi', 'Scholar, teacher and Grand Khadi of Northern Nigeria. He received the King Faisal award for service to Islam in 1987 and died in September 1992.'],
    ['The place', 'Abubakar Gumi College', 'The late Alhaji Ahmadu Chanchangi built the college in Tudun Wada. Children from modest homes, many of them orphans, studied Western subjects in the morning and Islamic studies in the afternoon.'],
    ['The next step', 'A university on the same ground', 'In October 2026 the Kaduna State Governor waived what was owed on the college’s land title, so that a university and a school of nursing can be established there.'],
];

const progress = [
    ['Land title', 'Obligations waived, October 2026', true],
    ['University licence', 'Status to be confirmed by the university', false],
    ['Admission', 'Not open. Dates will be announced here first', false],
];

const steps = [
    ['Apply', 'One form for your details, results and documents.'],
    ['Pay', 'Online payment, and a receipt anyone can verify by QR code.'],
    ['Register', 'Choose your courses and print your exam card.'],
    ['See results', 'Approved results and CGPA, every semester.'],
];

export default function Website({ faculties = [] }) {
    const { university } = usePage().props;
    const [open, setOpen] = useState(false);
    const [tab, setTab] = useState(0);
    const faculty = faculties[tab];

    return (
        <>
            <Head title="Home">
                <meta name="description" content="Sheikh Abubakar Gumi University, a proposed university in Tudun Wada, Kaduna." />
            </Head>
            <div className="overflow-x-clip bg-cream text-ink">
                <header className="sticky top-0 z-30 border-b border-sand/80 bg-cream/90 backdrop-blur">
                    <div className="mx-auto flex h-20 max-w-[1240px] items-center gap-6 px-5 sm:px-8">
                        <Link href="/" className="flex min-w-0 items-center gap-3">
                            <Crest size="md" />
                            <span className="font-serif text-lg leading-tight font-semibold text-forest-950 sm:text-xl">Sheikh Abubakar<br className="sm:hidden" /> Gumi University</span>
                        </Link>
                        <nav className="ml-auto hidden items-center gap-7 text-[15px] font-medium lg:flex" aria-label="Main">
                            {nav.map(([href, label]) => <a key={href} href={href} className="py-2 hover:text-forest-600">{label}</a>)}
                            <Link href="/portals" className="inline-flex min-h-11 items-center rounded-full bg-forest-800 px-5 font-semibold text-white hover:bg-forest-900">Portals</Link>
                        </nav>
                        <button type="button" onClick={() => setOpen((v) => !v)} className="ml-auto inline-flex size-11 items-center justify-center rounded-full border border-sand bg-white lg:hidden" aria-label={open ? 'Close menu' : 'Open menu'} aria-expanded={open}>
                            {open ? <X className="size-5" /> : <Menu className="size-5" />}
                        </button>
                    </div>
                    {open && (
                        <nav className="grid border-t border-sand bg-cream px-5 py-3 lg:hidden" aria-label="Main">
                            {nav.map(([href, label]) => <a key={href} href={href} onClick={() => setOpen(false)} className="flex min-h-12 items-center text-lg font-medium">{label}</a>)}
                            <Link href="/portals" className="mt-2 flex min-h-12 items-center justify-center rounded-full bg-forest-800 font-semibold text-white">Portals</Link>
                        </nav>
                    )}
                </header>

                <main>
                    <section className="mx-auto grid max-w-[1240px] items-end gap-12 px-5 pt-12 pb-16 sm:px-8 lg:grid-cols-[1.12fr_1fr] lg:gap-16 lg:pt-16 lg:pb-20">
                        <div className="rise lg:pb-10">
                            <p className="text-[15px] font-semibold text-torch-600">Proposed university, Tudun Wada, Kaduna</p>
                            <h1 className="mt-4 text-[2.75rem] leading-[1.04] font-semibold text-forest-950 sm:text-6xl xl:text-[4.6rem]">A new university on a campus Kaduna knows</h1>
                            <p className="mt-6 max-w-xl text-lg leading-relaxed text-ink/80">Sheikh Abubakar Gumi University will continue the work of the college that stood here, with degrees in health, science and the arts.</p>
                            <div className="mt-8 flex flex-wrap gap-3">
                                <a href="#progress" className="inline-flex min-h-13 items-center gap-2 rounded-full bg-forest-800 px-7 py-3.5 font-semibold text-white hover:bg-forest-900">See our progress <ArrowRight className="size-4" aria-hidden /></a>
                                <a href="#programmes" className="inline-flex min-h-13 items-center rounded-full border border-forest-800/30 px-7 py-3.5 font-semibold text-forest-800 hover:border-forest-800">Planned programmes</a>
                            </div>
                        </div>
                        <div className="flex items-end gap-3 sm:gap-5">
                            <Arch icon={Microscope} label="Science" delay="120ms" height="clamp(230px, 30vw, 380px)" tone={{ box: 'bg-forest-800', line: 'text-white/20', disc: 'bg-cream text-forest-800' }} />
                            <Arch icon={BookOpen} label="Learning" delay="0ms" height="clamp(300px, 39vw, 500px)" tone={{ box: 'bg-gold-300', line: 'text-forest-950/15', disc: 'bg-forest-950 text-gold-300' }} />
                            <Arch icon={Stethoscope} label="Health" delay="240ms" height="clamp(230px, 30vw, 380px)" tone={{ box: 'bg-torch-600', line: 'text-white/20', disc: 'bg-cream text-torch-600' }} />
                        </div>
                    </section>

                    <section id="story" className="relative bg-forest-900 text-white">
                        <Lattice className="text-white/[0.045]" size={120} />
                        <div className="relative mx-auto max-w-[1240px] px-5 py-20 sm:px-8 lg:py-28">
                            <h2 className="max-w-3xl text-4xl leading-tight font-semibold sm:text-5xl">Named for a teacher, built on a gift</h2>
                            <ol className="mt-14 grid gap-10 md:grid-cols-3 md:gap-0">
                                {story.map(([when, title, text], i) => (
                                    <li key={title} className={clsx('border-t border-gold-400/60 pt-6', i < 2 && 'md:pr-10')}>
                                        <p className="font-semibold text-gold-300">{when}</p>
                                        <h3 className="mt-3 text-2xl leading-snug font-semibold">{title}</h3>
                                        <p className="mt-3 leading-relaxed text-forest-100/90">{text}</p>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    {faculty && (
                        <section id="programmes" className="mx-auto max-w-[1240px] px-5 py-20 sm:px-8 lg:py-28">
                            <div className="flex flex-wrap items-end justify-between gap-6">
                                <h2 className="max-w-2xl text-4xl leading-tight font-semibold text-forest-950 sm:text-5xl">What you could study</h2>
                                <p className="max-w-sm text-[15px] text-muted">Sample list for this demonstration. The university will announce its approved programmes.</p>
                            </div>
                            <div className="mt-12 grid gap-8 lg:grid-cols-[22rem_1fr] lg:gap-14">
                                <div className="flex gap-2 overflow-x-auto pb-2 lg:flex-col lg:gap-0 lg:overflow-visible lg:pb-0" role="tablist" aria-label="Faculties">
                                    {faculties.map((f, i) => (
                                        <button key={f.name} type="button" role="tab" aria-selected={i === tab} onClick={() => setTab(i)}
                                            className={clsx('min-h-12 shrink-0 rounded-full border px-5 text-left font-semibold lg:rounded-none lg:border-0 lg:border-l-4 lg:py-5 lg:text-lg', i === tab ? 'border-forest-800 bg-forest-800 text-white lg:border-torch-600 lg:bg-white lg:text-forest-950' : 'border-sand text-muted hover:text-forest-800')}>
                                            {f.name.replace('Faculty of ', '')}
                                        </button>
                                    ))}
                                </div>
                                <ul key={faculty.name} className="divide-y divide-sand border-y border-sand" role="tabpanel">
                                    {faculty.programmes.map((p) => (
                                        <li key={p.slug}>
                                            <Link href={`/programmes/${p.slug}`} className="group flex items-center gap-5 py-6 transition-[padding] hover:pl-3">
                                                <span className="flex-1 font-serif text-2xl font-semibold text-forest-950 sm:text-[1.7rem]">{p.name}</span>
                                                <span className="hidden text-muted sm:block">{p.award}, {p.years} years</span>
                                                <ArrowUpRight className="size-6 text-forest-800 transition-transform group-hover:translate-x-1 group-hover:-translate-y-1" aria-hidden />
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </section>
                    )}

                    <section id="progress" className="bg-white">
                        <div className="mx-auto grid max-w-[1240px] gap-12 px-5 py-20 sm:px-8 lg:grid-cols-2 lg:gap-20 lg:py-28">
                            <div>
                                <h2 className="text-4xl leading-tight font-semibold text-forest-950 sm:text-5xl">Where things stand</h2>
                                <p className="mt-5 max-w-md text-lg leading-relaxed text-ink/80">We will say plainly what has been approved and what has not. If someone offers you admission before it opens here, it is not from us.</p>
                                <Link href="/contact" className="mt-8 inline-flex items-center gap-2 border-b-2 border-forest-800 pb-1 font-semibold text-forest-800">Ask us a question <ArrowRight className="size-4" aria-hidden /></Link>
                            </div>
                            <ul className="divide-y divide-sand border-y border-sand">
                                {progress.map(([name, status, done]) => (
                                    <li key={name} className="flex items-center gap-5 py-7">
                                        <span className={clsx('flex size-12 shrink-0 items-center justify-center rounded-full', done ? 'bg-forest-800 text-white' : 'bg-gold-100 text-gold-ink')}>
                                            {done ? <Check className="size-6" aria-hidden /> : <Clock className="size-6" aria-hidden />}
                                        </span>
                                        <span>
                                            <span className="block text-xl font-semibold text-forest-950">{name}</span>
                                            <span className="block text-ink/75">{status}</span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </section>

                    <section className="bg-gold-100">
                        <div className="mx-auto max-w-[1240px] px-5 py-20 sm:px-8 lg:py-24">
                            <div className="flex flex-wrap items-end justify-between gap-6">
                                <h2 className="max-w-2xl text-4xl leading-tight font-semibold text-forest-950 sm:text-5xl">From application to results, on your phone</h2>
                                <Link href="/portals" className="inline-flex min-h-12 items-center gap-2 rounded-full bg-forest-800 px-6 font-semibold text-white hover:bg-forest-900">Open the portals <ArrowRight className="size-4" aria-hidden /></Link>
                            </div>
                            <ol className="mt-12 grid gap-px overflow-hidden rounded-3xl bg-gold-400/60 sm:grid-cols-2 lg:grid-cols-4">
                                {steps.map(([name, text], i) => (
                                    <li key={name} className="bg-cream p-7">
                                        <span className="font-serif text-4xl font-semibold text-torch-600">{i + 1}</span>
                                        <h3 className="mt-6 text-2xl font-semibold text-forest-950">{name}</h3>
                                        <p className="mt-2 leading-relaxed text-ink/80">{text}</p>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>
                </main>

                <footer id="visit" className="relative bg-forest-950 text-white">
                    <Lattice className="text-white/[0.04]" size={120} />
                    <div className="relative mx-auto grid max-w-[1240px] gap-12 px-5 py-20 sm:px-8 lg:grid-cols-[1.4fr_1fr]">
                        <div>
                            <h2 className="text-4xl font-semibold sm:text-5xl">Visit us in Tudun Wada</h2>
                            <p className="mt-6 flex max-w-lg gap-3 text-xl leading-relaxed text-forest-100"><MapPin className="mt-1 size-6 shrink-0 text-gold-300" aria-hidden />{university.address}</p>
                            <p className="mt-3 pl-9 text-forest-100/80">Proposed temporary site</p>
                        </div>
                        <div className="flex items-center gap-5 lg:justify-end">
                            <Crest size="xl" />
                            <div>
                                <p className="font-serif text-2xl leading-tight font-semibold">Sheikh Abubakar<br />Gumi University</p>
                                <p className="mt-2 text-sm text-forest-100/80">Sample website by Harfasoft Academy Limited</p>
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
