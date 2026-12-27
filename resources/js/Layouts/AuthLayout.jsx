import { Head, Link, usePage } from '@inertiajs/react';
import { Crest } from './Brand';
import Flash from './Flash';

/**
 * Sign-in and registration screens. The left panel names the portal in the university's voice;
 * the right panel holds the form.
 */
export default function AuthLayout({ title, portalName, intro, children, aside }) {
    const { university } = usePage().props;

    return (
        <>
            <Head title={title} />
            <div className="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
                <div className="relative hidden overflow-hidden bg-forest-900 text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
                    {/* Concentric rings echo the crest's circular seal. */}
                    <svg className="pointer-events-none absolute -right-40 -bottom-40 size-[36rem] text-white/[0.05]" viewBox="0 0 200 200" aria-hidden>
                        {[96, 80, 64, 48].map((r) => <circle key={r} cx="100" cy="100" r={r} fill="none" stroke="currentColor" strokeWidth="1.2" />)}
                    </svg>
                    <Link href="/" className="relative flex items-center gap-4">
                        <Crest size="lg" />
                        <span className="leading-snug">
                            <span className="block font-serif text-xl font-semibold">{university.name}</span>
                            <span className="block text-sm text-forest-100/80">{university.institute}</span>
                        </span>
                    </Link>
                    <div className="relative max-w-md">
                        <p className="mb-3 h-1 w-12 rounded bg-gold-400" aria-hidden />
                        <h1 className="text-4xl leading-tight font-semibold">{portalName}</h1>
                        {intro && <p className="mt-4 text-base leading-relaxed text-forest-100/85">{intro}</p>}
                        {aside && <div className="mt-8">{aside}</div>}
                    </div>
                    <p className="relative font-serif text-sm text-forest-100/70 italic">{university.motto || university.address}</p>
                </div>

                <div className="flex flex-col justify-center px-5 py-10 sm:px-10 lg:px-16">
                    <div className="mx-auto w-full max-w-md">
                        <Link href="/" className="mb-8 flex items-center gap-3 lg:hidden">
                            <Crest size="md" />
                            <span>
                                <span className="block font-serif text-lg font-semibold text-forest-950">{university.name}</span>
                                <span className="block text-sm text-muted">{portalName}</span>
                            </span>
                        </Link>
                        <Flash />
                        {children}
                    </div>
                </div>
            </div>
        </>
    );
}
