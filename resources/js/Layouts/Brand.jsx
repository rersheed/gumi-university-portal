import { Link, usePage } from '@inertiajs/react';
import clsx from 'clsx';

/** The crest on a white disc, so it reads on dark green. */
export function Crest({ size = 'md', className }) {
    const s = { sm: 'size-10 p-1', md: 'size-12 p-1.5', lg: 'size-20 p-2', xl: 'size-28 p-3' }[size];
    return (
        <span className={clsx('inline-flex shrink-0 items-center justify-center rounded-full bg-white shadow-sm', s, className)}>
            <img src="/images/logo.png" alt="Sheikh Abubakar Gumi University crest" className="size-full object-contain" />
        </span>
    );
}

export function Wordmark({ portal, light = true, href = '/' }) {
    const { university } = usePage().props;
    return (
        <Link href={href} className="flex items-center gap-3">
            <Crest size="sm" />
            <span className="min-w-0 leading-tight">
                <span className={clsx('block font-serif text-lg font-semibold', light ? 'text-white' : 'text-forest-950')}>{university?.short || 'Gumi University'}</span>
                {portal && <span className={clsx('block truncate text-xs', light ? 'text-forest-100/80' : 'text-muted')}>{portal}</span>}
            </span>
        </Link>
    );
}
