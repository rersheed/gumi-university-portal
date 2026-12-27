import { Link, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { Check } from 'lucide-react';

/**
 * Where the applicant is in the form. A-level results and referees appear only when the admin has
 * switched them on for the applicant's level (Staff portal > Application form setup).
 */
export default function Steps({ current }) {
    const sections = usePage().props.auth?.user?.sections ?? {};
    const steps = [
        { href: '/apply/details', label: 'Personal details' },
        { href: '/apply/olevels', label: "O'level results" },
        sections.alevels && sections.alevels !== 'off' && { href: '/apply/alevels', label: 'A-level results' },
        sections.referees && sections.referees !== 'off' && { href: '/apply/referees', label: 'Referees' },
        { href: '/apply/documents', label: 'Photo and documents' },
    ].filter(Boolean);
    const index = steps.findIndex((s) => s.href === current);

    return (
        <ol className={clsx('mb-6 grid gap-2', { 3: 'grid-cols-3', 4: 'grid-cols-4', 5: 'grid-cols-5' }[steps.length])} aria-label="Application steps">
            {steps.map((s, i) => (
                <li key={s.href}>
                    <Link
                        href={s.href}
                        className={clsx('block border-t-4 pt-2 text-sm', i < index ? 'border-forest-600 text-forest-800' : i === index ? 'border-gold-400 font-semibold text-forest-950' : 'border-line text-muted')}
                        aria-current={i === index ? 'step' : undefined}
                    >
                        <span className="flex items-center gap-1.5">
                            {i < index && <Check className="size-3.5" aria-hidden />}
                            Step {i + 1}
                        </span>
                        <span className="hidden sm:block">{s.label}</span>
                    </Link>
                </li>
            ))}
        </ol>
    );
}
