import { Link } from '@inertiajs/react';
import clsx from 'clsx';
import { ChevronRight, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import PublicLayout, { Rings } from '@/Layouts/PublicLayout';
import { formatNaira } from '@/lib/format';
import { chipClass, levelLabel, MODE_LABELS, modesText, scoreChip, years } from './shared';

/** Filters live in the address bar (q, faculty, mode, score) so a filtered list can be shared. */
function readQuery() {
    const q = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search);
    return {
        q: q.get('q') || '',
        faculty: (q.get('faculty') || '').split(',').filter(Boolean).map(Number),
        mode: q.get('mode') || '',
        score: q.get('score') || '',
    };
}

function writeQuery(f) {
    const params = new URLSearchParams();
    if (f.q) params.set('q', f.q);
    if (f.faculty.length) params.set('faculty', f.faculty.join(','));
    if (f.mode) params.set('mode', f.mode);
    if (f.score) params.set('score', f.score);
    // Keep the path the page was opened on: "/" on the admissions site, "/programmes" otherwise.
    const path = window.location.pathname === '/' ? '/' : '/programmes';
    const next = `${path}${params.toString() ? `?${params}` : ''}`;
    // Keep Inertia's page state; only the address changes, so the list is never reloaded from the server.
    window.history.replaceState(window.history.state, '', next);
}

function FeeLine({ applicationFee, applicationFeeFrom, className }) {
    if (applicationFee === null && applicationFeeFrom === null) return null;
    return (
        <p className={className}>
            <strong>{applicationFee !== null ? `Application form: ${formatNaira(applicationFee)}` : `Application form from ${formatNaira(applicationFeeFrom)}`}</strong>
            <span className="ml-2">{applicationFee !== null ? 'for every programme, paid online when you apply' : 'depending on the programme'}</span>
        </p>
    );
}

function Row({ p, score, minScore, showScore }) {
    const chip = showScore || !p.entry_modes.includes('UTME') ? scoreChip(p, showScore ? score : '', minScore) : scoreChip(p, '', minScore);
    const facts = [years(p.duration_years), modesText(p.entry_modes)].filter(Boolean).join(' · ');
    return (
        <li>
            <Link href={`/programmes/${p.slug}`} className="group flex min-h-16 items-center gap-4 px-5 py-4 hover:bg-cream/60 sm:px-7">
                <span className="min-w-0 flex-1">
                    <span className="block text-base font-semibold text-ink sm:text-[17px]">
                        <span className="sm:hidden">{p.name}</span>
                        <span className="hidden sm:inline">{p.award} {p.name}</span>
                    </span>
                    <span className="block text-sm text-muted">
                        <span className="sm:hidden">{[p.award, years(p.duration_years), p.utme_cutoff && `cut-off ${p.utme_cutoff}`].filter(Boolean).join(' · ')}</span>
                        <span className="hidden sm:inline">{facts}</span>
                    </span>
                </span>
                <span className={clsx('hidden shrink-0 rounded-full px-3 py-1 text-xs font-semibold sm:inline-flex', chipClass[chip.tone])}>{chip.text}</span>
                <span className="hidden shrink-0 text-[15px] font-medium text-forest-800 group-hover:underline sm:inline">View details</span>
                <ChevronRight className="size-5 shrink-0 text-forest-800 sm:hidden" aria-hidden />
            </Link>
        </li>
    );
}

function FacultyCard({ faculty, programmes, score, minScore, showScore }) {
    const [all, setAll] = useState(false);
    const shown = all ? programmes : programmes.slice(0, 4);
    const meta = [
        `${programmes.length} programme${programmes.length === 1 ? '' : 's'}`,
        faculty.application_fee !== null && `application form ${formatNaira(faculty.application_fee)}`,
        faculty.school_fees_from !== null && `school fees from ${formatNaira(faculty.school_fees_from)} a session`,
    ].filter(Boolean).join(' · ');

    return (
        <section className="overflow-hidden rounded-[22px] border border-sand bg-white" aria-labelledby={`f-${faculty.id}`}>
            <header className="border-b border-sand bg-forest-50 px-5 py-3 sm:flex sm:flex-wrap sm:items-baseline sm:gap-x-4 sm:bg-white sm:px-7 sm:py-5">
                <h2 id={`f-${faculty.id}`} className="text-base font-semibold text-forest-900 sm:text-[21px] sm:text-forest-950">
                    {faculty.name}
                    {faculty.school_fees_from !== null && <span className="font-sans text-base sm:hidden"> · from {formatNaira(faculty.school_fees_from)}</span>}
                </h2>
                <p className="hidden text-sm text-muted sm:block">{meta}</p>
            </header>
            <ul className="divide-y divide-sand">
                {shown.map((p) => <Row key={p.id} p={p} score={score} minScore={minScore} showScore={showScore} />)}
            </ul>
            {programmes.length > 4 && (
                <button type="button" onClick={() => setAll((v) => !v)} className="min-h-12 w-full border-t border-sand bg-cream/50 text-[15px] font-medium text-forest-800 hover:bg-cream">
                    {all ? 'Show fewer programmes' : `Show ${programmes.length - 4} more programme${programmes.length - 4 === 1 ? '' : 's'}`}
                </button>
            )}
        </section>
    );
}

export default function Programmes({ session, faculties, programmes, applicationFee, applicationFeeFrom, usesUtme, entryModes, minUtmeScore }) {
    const [f, setF] = useState(readQuery);
    const [showAllFaculties, setShowAllFaculties] = useState(false);
    const update = (patch) => setF((old) => ({ ...old, ...patch }));
    useEffect(() => writeQuery(f), [f]);

    const showScore = usesUtme && (f.mode === '' || f.mode === 'UTME');
    const results = useMemo(() => {
        const term = f.q.trim().toLowerCase();
        return programmes.filter((p) => (
            (!f.faculty.length || f.faculty.includes(p.faculty.id))
            && (!f.mode || p.entry_modes.includes(f.mode))
            && (!term || [p.name, p.award, p.department?.name, p.faculty?.name].filter(Boolean).some((s) => s.toLowerCase().includes(term)))
        ));
    }, [programmes, f]);
    const groups = faculties
        .map((fac) => ({ faculty: fac, programmes: results.filter((p) => p.faculty.id === fac.id) }))
        .filter((g) => g.programmes.length > 0);
    const facultyList = showAllFaculties ? faculties : faculties.slice(0, 7);
    const toggleFaculty = (id) => update({ faculty: f.faculty.includes(id) ? f.faculty.filter((x) => x !== id) : [...f.faculty, id] });
    const label = levelLabel(entryModes);

    const searchBox = (
        <form className="flex gap-3" role="search" onSubmit={(e) => e.preventDefault()}>
            <label className="relative min-w-0 flex-1">
                <span className="sr-only">Search programmes</span>
                <Search className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted" aria-hidden />
                <input type="search" value={f.q} onChange={(e) => update({ q: e.target.value })} placeholder={programmes[0] ? `Search e.g. ${programmes.slice(0, 3).map((p) => p.name).join(', ')}` : 'Search programmes'}
                    className="min-h-12 w-full rounded-[14px] border border-sand bg-white py-3 pr-4 pl-12 text-base text-ink placeholder:text-muted focus:border-forest-600 focus:outline-none" />
            </label>
            <button type="submit" className="hidden min-h-12 rounded-[14px] bg-mustard px-7 text-base font-semibold text-mustard-ink hover:brightness-95 lg:block">Search</button>
        </form>
    );

    return (
        <PublicLayout title="Programmes" description={`Programmes offered for the ${session || 'current'} session, with requirements, duration and fees.`}>
            {/* Desktop and tablet hero */}
            <section className="relative mb-8 hidden overflow-hidden rounded-[28px] bg-forest-900 px-12 py-14 text-white lg:block">
                <Rings className="-top-24 -right-24 size-[26rem]" />
                <p className="relative text-[15px] font-semibold text-gold-300">{label}{session ? ` · ${session}` : ''}</p>
                <h1 className="relative mt-3 max-w-3xl text-[44px] leading-tight font-semibold">Find a programme that fits you</h1>
                <p className="relative mt-3 max-w-2xl text-lg text-forest-100/90">
                    See what each course needs{usesUtme ? ', the JAMB cut-off' : ''}, how long it takes and what it costs, before you pay for a form.
                </p>
                <div className="relative mt-8 max-w-3xl">{searchBox}</div>
                <FeeLine applicationFee={applicationFee} applicationFeeFrom={applicationFeeFrom} className="relative mt-6 inline-block rounded-xl bg-white/10 px-4 py-2.5 text-[15px] text-forest-50 [&_strong]:text-gold-300" />
            </section>

            {/* Phones */}
            <section className="mb-5 lg:hidden">
                <h1 className="text-[28px] font-semibold text-forest-950">Find a programme</h1>
                <div className="mt-4">{searchBox}</div>
                <FeeLine applicationFee={applicationFee} applicationFeeFrom={applicationFeeFrom} className="mt-4 rounded-xl bg-gold-soft px-4 py-3 text-[15px] text-gold-ink" />
                {faculties.length > 1 && (
                    <div className="-mx-5 mt-4 flex gap-2 overflow-x-auto px-5 pb-1" role="group" aria-label="Faculty">
                        {[{ id: null, name: 'All' }, ...faculties].map((fac) => {
                            const on = fac.id === null ? f.faculty.length === 0 : f.faculty.length === 1 && f.faculty[0] === fac.id;
                            return (
                                <button key={fac.id ?? 'all'} type="button" aria-pressed={on} onClick={() => update({ faculty: fac.id === null ? [] : [fac.id] })}
                                    className={clsx('min-h-11 shrink-0 rounded-full border px-5 text-[15px] font-medium', on ? 'border-forest-900 bg-forest-900 text-white' : 'border-sand bg-white text-ink')}>
                                    {fac.name.replace(/^(Faculty of|Faculty of)\s+/i, '').replace(/ Programmes$/, '')}
                                </button>
                            );
                        })}
                    </div>
                )}
            </section>

            <div className="grid gap-6 lg:grid-cols-[300px_minmax(0,1fr)] lg:items-start">
                <aside className="hidden rounded-[22px] border border-sand bg-white p-6 lg:block" aria-label="Filters">
                    {faculties.length > 0 && (
                        <fieldset>
                            <legend className="mb-2 text-[15px] font-semibold">Faculty</legend>
                            <label className="flex min-h-11 cursor-pointer items-center gap-3 text-[15px]">
                                <input type="checkbox" className="size-5 accent-forest-800" checked={f.faculty.length === 0} onChange={() => update({ faculty: [] })} />
                                All faculties
                            </label>
                            {facultyList.map((fac) => (
                                <label key={fac.id} className="flex min-h-11 cursor-pointer items-center gap-3 text-[15px]">
                                    <input type="checkbox" className="size-5 accent-forest-800" checked={f.faculty.includes(fac.id)} onChange={() => toggleFaculty(fac.id)} />
                                    {fac.name}
                                </label>
                            ))}
                            {faculties.length > 7 && (
                                <button type="button" className="mt-1 min-h-11 text-[15px] font-medium text-forest-800 hover:underline" onClick={() => setShowAllFaculties((v) => !v)}>
                                    {showAllFaculties ? 'Show fewer faculties' : 'Show all faculties'}
                                </button>
                            )}
                        </fieldset>
                    )}

                    {entryModes.length > 1 && (
                        <fieldset className="mt-5">
                            <legend className="mb-2 text-[15px] font-semibold">How you're applying</legend>
                            {[['', 'Any'], ...entryModes.map((m) => [m, MODE_LABELS[m] || m])].map(([value, text]) => (
                                <label key={value || 'any'} className="flex min-h-11 cursor-pointer items-center gap-3 text-[15px]">
                                    <input type="radio" name="mode" className="size-5 accent-forest-800" checked={f.mode === value} onChange={() => update({ mode: value })} />
                                    {text}
                                </label>
                            ))}
                        </fieldset>
                    )}

                    {showScore && (
                        <div className="mt-5">
                            <label htmlFor="score" className="mb-2 block text-[15px] font-semibold">My JAMB score</label>
                            <input id="score" type="number" inputMode="numeric" min="0" max="400" value={f.score} onChange={(e) => update({ score: e.target.value })}
                                className="min-h-12 w-full rounded-[14px] border border-sand px-4 text-base focus:border-forest-600 focus:outline-none" aria-describedby="score-hint" />
                            <p id="score-hint" className="mt-1.5 text-sm text-muted">We'll show which programmes you qualify for.</p>
                        </div>
                    )}
                </aside>

                <div>
                    <p className="mb-4 hidden text-[15px] text-muted lg:block" aria-live="polite">
                        <strong className="text-ink">Showing {results.length} programme{results.length === 1 ? '' : 's'}{groups.length > 1 ? ` in ${groups.length} faculties` : ''}</strong>
                        {usesUtme && ' · fees are per session for Kaduna indigenes; other states pay more'}
                    </p>
                    <div className="space-y-5">
                        {groups.map((g) => <FacultyCard key={g.faculty.id} faculty={g.faculty} programmes={g.programmes} score={f.score} minScore={minUtmeScore} showScore={showScore} />)}
                        {groups.length === 0 && (
                            <div className="rounded-[22px] border border-sand bg-white p-8 text-center">
                                <p className="font-serif text-xl font-semibold text-forest-950">No programmes match</p>
                                <p className="mt-1 text-muted">Try another search or clear the filters.</p>
                                <button type="button" className="mt-4 min-h-12 rounded-[14px] bg-forest-800 px-6 font-semibold text-white" onClick={() => setF({ q: '', faculty: [], mode: '', score: '' })}>Clear filters</button>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
