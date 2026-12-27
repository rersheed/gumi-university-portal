import { Head, Link, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { Menu, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Crest } from './Brand';
import Flash from './Flash';

/** Concentric gold rings: the only decoration on dark green hero panels. */
export function Rings({ className }) {
    return (
        <svg className={clsx('pointer-events-none absolute text-gold-300/25', className)} viewBox="0 0 200 200" aria-hidden>
            {[96, 78, 60].map((r) => <circle key={r} cx="100" cy="100" r={r} fill="none" stroke="currentColor" strokeWidth="1" />)}
        </svg>
    );
}

const links = [
    { label: 'Programmes', href: '/programmes', match: '/programmes', home: true },
    { label: 'Fees and how to apply', href: '/fees-and-how-to-apply', match: '/fees-and-how-to-apply' },
    { label: 'Contact', href: '/contact', match: '/contact' },
];

/**
 * Public admissions pages: cream background, header with an Apply button, dark green footer,
 * and on phones a menu drawer plus one sticky action at the bottom.
 */
export default function PublicLayout({ title, description, action, children }) {
    const { url, props } = usePage();
    const { university, site = {}, applyHref = '/apply/schools' } = props;
    const [open, setOpen] = useState(false);
    const bottom = action ?? { label: 'Apply now', href: applyHref };
    // On the admissions site the Programmes page is also its home ("/").
    const isActive = (l) => url === l.match || url.startsWith(`${l.match}/`) || url.startsWith(`${l.match}?`) || (l.home && (url === '/' || url.startsWith('/?')));

    useEffect(() => setOpen(false), [url]);

    return (
        <>
            <Head title={title}>
                {description && <meta name="description" content={description} />}
            </Head>
            <div className="min-h-screen bg-cream text-ink">
                <header className="mx-auto flex max-w-[1200px] items-center gap-4 px-5 py-4 sm:px-8 sm:py-5">
                    <Link href="/" className="flex min-w-0 items-center gap-3">
                        <Crest size="sm" />
                        <span className="min-w-0 leading-tight">
                            <span className="block truncate font-serif text-lg font-semibold text-forest-950 sm:text-xl">{university.name}</span>
                            <span className="block truncate text-xs text-muted sm:text-sm">Admissions</span>
                        </span>
                    </Link>
                    <nav className="ml-auto hidden items-center gap-1 lg:flex" aria-label="Main">
                        {links.map((l) => (
                            <Link key={l.href} href={l.href} aria-current={isActive(l) ? 'page' : undefined}
                                className={clsx('rounded-xl px-4 py-2.5 text-[15px] font-medium', isActive(l) ? 'bg-forest-50 text-forest-900' : 'text-ink hover:bg-white')}>
                                {l.label}
                            </Link>
                        ))}
                        <Link href="/apply/login" className="rounded-xl px-4 py-2.5 text-[15px] font-medium text-ink hover:bg-white">Sign in</Link>
                        <Link href={applyHref} className="ml-1 inline-flex min-h-12 items-center rounded-[14px] bg-mustard px-5 text-[15px] font-semibold text-mustard-ink hover:brightness-95">Apply now</Link>
                    </nav>
                    <button type="button" className="ml-auto inline-flex size-11 items-center justify-center rounded-xl text-forest-900 hover:bg-white lg:hidden" onClick={() => setOpen(true)} aria-label="Open menu" aria-expanded={open}>
                        <Menu className="size-6" />
                    </button>
                </header>

                {/* Phone menu: a rounded card that slides in, like the portal drawer */}
                <div className={clsx('fixed inset-0 z-50 lg:hidden', open ? 'pointer-events-auto' : 'pointer-events-none')} aria-hidden={!open}>
                    <div className={clsx('absolute inset-0 bg-forest-950/50 transition-opacity', open ? 'opacity-100' : 'opacity-0')} onClick={() => setOpen(false)} />
                    <div className={clsx('absolute top-3 right-3 left-3 rounded-[22px] border border-sand bg-white p-4 shadow-xl transition-transform duration-200', open ? 'translate-y-0' : '-translate-y-[120%]')}
                        style={{ top: 'max(0.75rem, env(safe-area-inset-top))' }}>
                        <div className="mb-2 flex items-center justify-between">
                            <span className="font-serif text-lg font-semibold text-forest-950">Menu</span>
                            <button type="button" className="inline-flex size-11 items-center justify-center rounded-xl hover:bg-cream" onClick={() => setOpen(false)} aria-label="Close menu"><X className="size-5" /></button>
                        </div>
                        <nav className="grid gap-1" aria-label="Main">
                            {links.map((l) => (
                                <Link key={l.href} href={l.href} aria-current={isActive(l) ? 'page' : undefined}
                                    className={clsx('flex min-h-12 items-center rounded-xl px-4 text-base font-medium', isActive(l) ? 'bg-forest-50 text-forest-900' : 'hover:bg-cream')}>
                                    {l.label}
                                </Link>
                            ))}
                            <Link href="/apply/login" className="flex min-h-12 items-center rounded-xl px-4 text-base font-medium hover:bg-cream">Sign in</Link>
                        </nav>
                    </div>
                </div>

                <main className="mx-auto max-w-[1200px] px-5 pb-28 sm:px-8 lg:pb-16">
                    <Flash />
                    {children}
                </main>

                <footer className="bg-forest-900 text-white">
                    <div className="mx-auto grid max-w-[1200px] gap-8 px-5 py-10 pb-28 sm:px-8 md:grid-cols-3 lg:pb-10">
                        <div>
                            <p className="font-serif text-xl font-semibold">{university.name}</p>
                            <p className="text-sm text-forest-100/85">{university.institute}</p>
                            <p className="mt-2 text-sm text-forest-100/85">{site.address || university.address}</p>
                        </div>
                        <div>
                            <p className="font-semibold">Admissions office</p>
                            <p className="mt-2 text-sm text-forest-100/85">
                                {site.admissions_phone && <a href={`tel:${site.admissions_phone.replace(/\s+/g, '')}`} className="hover:underline">{site.admissions_phone}</a>}
                                {site.admissions_phone && site.admissions_email && ' · '}
                                {site.admissions_email && <a href={`mailto:${site.admissions_email}`} className="hover:underline">{site.admissions_email}</a>}
                                {!site.admissions_phone && !site.admissions_email && <Link href="/contact" className="underline">Contact us</Link>}
                            </p>
                            {site.office_hours && <p className="mt-1 text-sm text-forest-100/85">{site.office_hours}</p>}
                        </div>
                        <div>
                            <p className="font-semibold">Quick links</p>
                            <p className="mt-2 text-sm">
                                {links.map((l, i) => (
                                    <span key={l.href}>{i > 0 && <span className="text-forest-100/60"> · </span>}<Link href={l.href} className="text-gold-300 underline underline-offset-2 hover:text-gold-100">{l.label}</Link></span>
                                ))}
                            </p>
                        </div>
                    </div>
                </footer>

                {/* Phones: one primary action, above the safe area */}
                <div className="fixed inset-x-0 bottom-0 z-30 border-t border-sand bg-cream/95 px-4 pt-3 backdrop-blur lg:hidden" style={{ paddingBottom: 'max(0.75rem, env(safe-area-inset-bottom))' }}>
                    <Link href={bottom.href} className={clsx('flex min-h-12 w-full items-center justify-center rounded-[14px] text-base font-semibold', bottom.tone === 'green' ? 'bg-forest-800 text-white' : 'bg-mustard text-mustard-ink')}>
                        {bottom.label}
                    </Link>
                </div>
            </div>
        </>
    );
}
