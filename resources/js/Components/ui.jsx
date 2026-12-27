import { Link, router } from '@inertiajs/react';
import clsx from 'clsx';
import { useEffect, useId, useRef, useState } from 'react';
import { ChevronLeft, ChevronRight, Eye, EyeOff, X } from 'lucide-react';

/* Buttons ---------------------------------------------------------------- */

const buttonStyles = {
    primary: 'bg-forest-800 text-white hover:bg-forest-700 active:bg-forest-900 shadow-sm',
    gold: 'bg-gold-400 text-forest-950 hover:bg-gold-300 active:bg-gold-500 shadow-sm',
    secondary: 'bg-white text-ink border border-line hover:border-forest-600 hover:text-forest-800',
    ghost: 'text-forest-800 hover:bg-forest-50',
    danger: 'bg-torch-600 text-white hover:bg-torch-700 shadow-sm',
    'danger-ghost': 'text-torch-600 hover:bg-torch-50',
};

const sizes = {
    sm: 'h-8 px-3 text-xs gap-1.5',
    md: 'h-10 px-4 text-sm gap-2',
    lg: 'h-12 px-6 text-base gap-2',
};

export function Button({ variant = 'primary', size = 'md', href, method, as, className, icon: Icon, children, loading, disabled, ...props }) {
    const cls = clsx(
        'inline-flex items-center justify-center rounded-md font-semibold whitespace-nowrap transition-colors disabled:cursor-not-allowed disabled:opacity-55',
        buttonStyles[variant],
        sizes[size],
        className,
    );
    const content = (
        <>
            {loading ? <Spinner /> : Icon ? <Icon className={size === 'sm' ? 'size-3.5' : 'size-4'} aria-hidden /> : null}
            {children}
        </>
    );
    if (href) {
        if (as === 'a') return <a href={href} className={cls} {...props}>{content}</a>;
        return <Link href={href} method={method} as={method ? 'button' : undefined} className={cls} {...props}>{content}</Link>;
    }
    return (
        <button className={cls} disabled={disabled || loading} {...props}>
            {content}
        </button>
    );
}

export function Spinner({ className }) {
    return <span className={clsx('inline-block size-4 animate-spin rounded-full border-2 border-current border-r-transparent', className)} aria-hidden />;
}

/* Form fields ------------------------------------------------------------ */

export function Field({ label, error, hint, children, className, required }) {
    const id = useId();
    const child = typeof children === 'function' ? children({ id, invalid: !!error }) : children;
    return (
        <div className={clsx('space-y-1.5', className)}>
            {label && (
                <label htmlFor={id} className="block text-sm font-medium text-ink">
                    {label}
                    {required && <span className="ml-0.5 text-torch-600" aria-hidden>*</span>}
                </label>
            )}
            {child}
            {hint && !error && <p className="text-xs text-muted">{hint}</p>}
            {error && <p className="text-xs font-medium text-torch-600" role="alert">{error}</p>}
        </div>
    );
}

export function Input({ label, error, hint, className, required, type, ...props }) {
    // Password fields get an eye button to show or hide what was typed.
    const [visible, setVisible] = useState(false);
    const isPassword = type === 'password';

    return (
        <Field label={label} error={error} hint={hint} className={className} required={required}>
            {({ id, invalid }) => (isPassword ? (
                <div className="relative">
                    <input id={id} aria-invalid={invalid} required={required} className="field-input pr-11" type={visible ? 'text' : 'password'} {...props} />
                    <button
                        type="button"
                        onClick={() => setVisible((v) => !v)}
                        className="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-muted hover:text-forest-800 focus-visible:text-forest-800 focus-visible:outline-none"
                        aria-label={visible ? 'Hide password' : 'Show password'}
                        aria-controls={id}
                        aria-pressed={visible}
                        title={visible ? 'Hide password' : 'Show password'}
                        disabled={props.disabled}
                    >
                        {visible ? <EyeOff className="size-[18px]" aria-hidden /> : <Eye className="size-[18px]" aria-hidden />}
                    </button>
                </div>
            ) : (
                <input id={id} aria-invalid={invalid} required={required} className="field-input" type={type} {...props} />
            ))}
        </Field>
    );
}

export function Select({ label, error, hint, className, options = [], placeholder = 'Select…', required, ...props }) {
    return (
        <Field label={label} error={error} hint={hint} className={className} required={required}>
            {({ id, invalid }) => (
                <select id={id} aria-invalid={invalid} required={required} className="field-input pr-8" {...props}>
                    {placeholder !== false && <option value="">{placeholder}</option>}
                    {options.map((o) => (
                        <option key={o.value} value={o.value}>{o.label}</option>
                    ))}
                </select>
            )}
        </Field>
    );
}

export function Textarea({ label, error, hint, className, required, rows = 3, ...props }) {
    return (
        <Field label={label} error={error} hint={hint} className={className} required={required}>
            {({ id, invalid }) => <textarea id={id} rows={rows} aria-invalid={invalid} required={required} className="field-input" {...props} />}
        </Field>
    );
}

export function Checkbox({ label, className, ...props }) {
    return (
        <label className={clsx('inline-flex cursor-pointer items-center gap-2 text-sm', className)}>
            <input type="checkbox" className="size-4 rounded border-line text-forest-800 accent-forest-800" {...props} />
            {label}
        </label>
    );
}

/* Surfaces --------------------------------------------------------------- */

export function Panel({ title, description, actions, children, className, padded = true, tone = 'white' }) {
    return (
        <section className={clsx('rounded-lg border border-line', tone === 'white' ? 'bg-white' : 'bg-forest-50', className)}>
            {(title || actions) && (
                <header className="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4">
                    <div className="min-w-0">
                        {title && <h2 className="text-lg font-semibold text-forest-950">{title}</h2>}
                        {description && <p className="mt-0.5 text-sm text-muted">{description}</p>}
                    </div>
                    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                </header>
            )}
            <div className={clsx(padded && 'p-5')}>{children}</div>
        </section>
    );
}

export function PageHeader({ title, description, actions, back }) {
    return (
        <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div className="min-w-0">
                {back && (
                    <Link href={back.href} className="mb-2 inline-flex items-center gap-1 text-sm font-medium text-forest-700 hover:text-forest-900">
                        <ChevronLeft className="size-4" aria-hidden /> {back.label}
                    </Link>
                )}
                <h1 className="text-2xl font-semibold text-forest-950 sm:text-3xl">{title}</h1>
                {description && <p className="mt-1 max-w-2xl text-sm text-muted">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function Stat({ label, value, note, href, accent }) {
    const body = (
        <div className={clsx('h-full rounded-lg border bg-white p-4', accent ? 'border-gold-400 bg-gold-50' : 'border-line', href && 'transition-colors hover:border-forest-600')}>
            <p className="text-sm text-muted">{label}</p>
            <p className="mt-1 font-serif text-3xl font-semibold text-forest-950 tabular-nums">{value}</p>
            {note && <p className="mt-1 text-xs text-muted">{note}</p>}
        </div>
    );
    return href ? <Link href={href} className="block h-full">{body}</Link> : body;
}

/* Status ----------------------------------------------------------------- */

const badgeTones = {
    green: 'bg-forest-100 text-forest-900',
    gold: 'bg-gold-100 text-[#6b5200]',
    red: 'bg-torch-50 text-torch-700',
    grey: 'bg-paper text-muted border border-line',
    dark: 'bg-forest-900 text-white',
};

const statusTone = {
    paid: 'green', confirmed: 'green', upheld: 'green', corrected: 'green', active: 'green', approved: 'green', published: 'green', admitted: 'green', accepted: 'green', 'Good standing': 'green',
    pending: 'gold', part_paid: 'gold', reserved: 'gold', requested: 'gold', awaiting_payment: 'gold', submitted: 'gold', under_review: 'gold', hod_approved: 'gold', dean_approved: 'gold', pending_fees: 'gold', query: 'gold', 'Carry over': 'gold',
    rejected: 'red', not_admitted: 'red', returned: 'red', suspended: 'red', withdrawn: 'red', cancelled: 'red', Probation: 'red',
    draft: 'grey', ended: 'grey', lifted: 'grey', deferred: 'grey', graduated: 'dark', not_started: 'grey', inactive: 'grey', retired: 'grey', on_leave: 'grey',
};

export function Badge({ tone, status, children, className }) {
    const t = tone || statusTone[status] || 'grey';
    return (
        <span className={clsx('inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap', badgeTones[t], className)}>
            {children}
        </span>
    );
}

export function Alert({ tone = 'gold', title, children, className, onClose }) {
    const tones = {
        gold: 'border-gold-400 bg-gold-50 text-[#4d3b00]',
        green: 'border-forest-600 bg-forest-50 text-forest-950',
        red: 'border-torch-600 bg-torch-50 text-torch-700',
    };
    return (
        <div className={clsx('flex items-start gap-3 rounded-md border-l-4 px-4 py-3 text-sm', tones[tone], className)} role={tone === 'red' ? 'alert' : 'status'}>
            <div className="min-w-0 flex-1">
                {title && <p className="font-semibold">{title}</p>}
                {children && <div className={clsx(title && 'mt-0.5')}>{children}</div>}
            </div>
            {onClose && (
                <button onClick={onClose} className="-mr-1 rounded p-0.5 opacity-70 hover:opacity-100" aria-label="Dismiss">
                    <X className="size-4" />
                </button>
            )}
        </div>
    );
}

export function EmptyState({ title, children, action }) {
    return (
        <div className="rounded-lg border border-dashed border-line bg-white px-6 py-10 text-center">
            <p className="font-serif text-lg font-semibold text-forest-950">{title}</p>
            {children && <div className="mx-auto mt-1 max-w-md text-sm text-muted">{children}</div>}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}

export function Avatar({ src, initials, size = 'md', className }) {
    const s = { sm: 'size-8 text-xs', md: 'size-10 text-sm', lg: 'size-16 text-lg', xl: 'size-24 text-2xl' }[size];
    return src ? (
        <img src={src} alt="" className={clsx('shrink-0 rounded-full object-cover ring-2 ring-white', s, className)} />
    ) : (
        <span className={clsx('inline-flex shrink-0 items-center justify-center rounded-full bg-forest-100 font-semibold text-forest-900', s, className)}>
            {initials}
        </span>
    );
}

/* Tables & navigation helpers --------------------------------------------- */

export function Table({ children, className }) {
    return (
        <div className={clsx('-mx-5 overflow-x-auto px-5', className)}>
            <table className="ledger">{children}</table>
        </div>
    );
}

export function Tabs({ items, current }) {
    return (
        <nav className="mb-5 flex gap-1 overflow-x-auto border-b border-line" aria-label="Sections">
            {items.map((t) => (
                <Link
                    key={t.value}
                    href={t.href}
                    preserveScroll
                    className={clsx(
                        '-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap',
                        current === t.value ? 'border-gold-400 text-forest-950' : 'border-transparent text-muted hover:text-forest-800',
                    )}
                    aria-current={current === t.value ? 'page' : undefined}
                >
                    {t.label}
                    {t.count !== undefined && <span className="rounded-full bg-paper px-1.5 text-xs tabular-nums">{t.count}</span>}
                </Link>
            ))}
        </nav>
    );
}

export function Pagination({ meta }) {
    if (!meta || meta.last_page <= 1) return null;
    const PageLink = ({ url, label, children }) =>
        url ? (
            <Link href={url} preserveScroll className="inline-flex size-8 items-center justify-center rounded-md border border-line bg-white hover:border-forest-600" aria-label={label}>
                {children}
            </Link>
        ) : (
            <span className="inline-flex size-8 items-center justify-center rounded-md border border-line bg-paper opacity-50" aria-hidden>
                {children}
            </span>
        );
    return (
        <div className="mt-4 flex items-center justify-between text-sm text-muted">
            <span className="tabular-nums">
                {meta.from}–{meta.to} of {meta.total}
            </span>
            <div className="flex gap-1">
                <PageLink url={meta.prev_page_url} label="Previous page"><ChevronLeft className="size-4" /></PageLink>
                <PageLink url={meta.next_page_url} label="Next page"><ChevronRight className="size-4" /></PageLink>
            </div>
        </div>
    );
}

/** Search box that updates the query string after the user pauses typing. */
export function SearchBox({ value, placeholder = 'Search', param = 'search', extra = {} }) {
    const timer = useRef();
    return (
        <input
            type="search"
            defaultValue={value || ''}
            placeholder={placeholder}
            className="field-input max-w-xs"
            onChange={(e) => {
                clearTimeout(timer.current);
                const v = e.target.value;
                timer.current = setTimeout(() => {
                    router.get(window.location.pathname, { ...extra, [param]: v || undefined }, { preserveState: true, replace: true });
                }, 350);
            }}
        />
    );
}

/* Dialog ----------------------------------------------------------------- */

export function Dialog({ open, onClose, title, children, footer, size = 'md' }) {
    const ref = useRef();
    useEffect(() => {
        const d = ref.current;
        if (!d) return;
        if (open && !d.open) d.showModal();
        if (!open && d.open) d.close();
    }, [open]);
    return (
        <dialog
            ref={ref}
            onClose={onClose}
            onClick={(e) => e.target === ref.current && onClose()}
            className={clsx('m-auto w-[calc(100%-2rem)] rounded-lg p-0 shadow-2xl backdrop:bg-forest-950/50', size === 'lg' ? 'max-w-2xl' : 'max-w-lg')}
        >
            {open && (
                <div>
                    <header className="flex items-center justify-between border-b border-line px-5 py-4">
                        <h2 className="text-lg font-semibold text-forest-950">{title}</h2>
                        <button onClick={onClose} className="rounded p-1 text-muted hover:bg-paper" aria-label="Close">
                            <X className="size-5" />
                        </button>
                    </header>
                    <div className="max-h-[70vh] overflow-y-auto px-5 py-4">{children}</div>
                    {footer && <footer className="flex justify-end gap-2 border-t border-line bg-paper px-5 py-3">{footer}</footer>}
                </div>
            )}
        </dialog>
    );
}

/** Read-only label/value pairs for record views. */
export function Details({ items, columns = 2 }) {
    return (
        <dl className={clsx('grid gap-x-6 gap-y-4', columns === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2')}>
            {items.filter(Boolean).map(([label, value]) => (
                <div key={label}>
                    <dt className="text-xs text-muted">{label}</dt>
                    <dd className="mt-0.5 text-sm font-medium text-ink">{value || '—'}</dd>
                </div>
            ))}
        </dl>
    );
}
