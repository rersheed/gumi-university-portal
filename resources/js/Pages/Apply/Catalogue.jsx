import { Link } from '@inertiajs/react';
import clsx from 'clsx';
import { ArrowRight } from 'lucide-react';
import PublicLayout, { Rings } from '@/Layouts/PublicLayout';
import { formatNaira } from '@/lib/format';

/** Open, opening soon or closed, with the relevant date. */
export function FormStatus({ form, large = false }) {
    const upcoming = !form.open && form.window?.state === 'upcoming';
    return (
        <span className="flex flex-col gap-1">
            <span className={clsx('inline-flex w-fit items-center rounded-full font-semibold', large ? 'px-4 py-1.5 text-sm' : 'px-3 py-1 text-xs',
                form.open ? 'bg-forest-50 text-forest-900' : upcoming ? 'bg-gold-soft text-gold-ink' : 'bg-cream text-muted ring-1 ring-sand')}>
                {form.open ? 'Open' : upcoming ? 'Opening soon' : 'Closed'}
            </span>
            {form.open && form.closes_on && <span className="text-sm text-muted">Closes {form.closes_on}</span>}
            {upcoming && form.opens_on && <span className="text-sm text-muted">Opens {form.opens_on}</span>}
        </span>
    );
}

function FormCard({ form, nested = false }) {
    return (
        <li>
            <article className={clsx('rounded-[22px] border border-sand bg-white p-6 sm:p-7', nested && 'sm:ml-8')}>
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="min-w-0 flex-1">
                        <p className="text-sm font-semibold text-forest-800">{form.kind_label}{form.within ? ` · ${form.within}` : ''}</p>
                        <h2 className="mt-1 text-2xl font-semibold text-forest-950 sm:text-[28px]">
                            <Link href={`/apply/schools/${form.slug}`} className="hover:underline">{form.name}</Link>
                        </h2>
                        <p className="mt-1 text-[15px] text-muted">{form.audience}</p>
                    </div>
                    <FormStatus form={form} />
                </div>
                {form.programmes?.length > 0 && (
                    <ul className="mt-4 flex flex-wrap gap-2" aria-label="Programmes accepting applicants">
                        {form.programmes.map((p) => <li key={p.code} className="rounded-full bg-forest-50 px-3.5 py-1.5 text-sm font-medium text-forest-900">{p.name}</li>)}
                    </ul>
                )}
                <div className="mt-5 flex flex-wrap gap-3">
                    {form.open && (
                        <Link href={`/apply/register?school=${form.slug}`} className="inline-flex min-h-12 items-center gap-2 rounded-[14px] bg-mustard px-6 font-semibold text-mustard-ink hover:brightness-95">
                            Start application <ArrowRight className="size-4" aria-hidden />
                        </Link>
                    )}
                    <Link href={`/apply/schools/${form.slug}`} className="inline-flex min-h-12 items-center rounded-[14px] border border-sand px-5 font-semibold text-ink hover:bg-cream">View form</Link>
                </div>
            </article>
            {form.children?.length > 0 && (
                <ul className="mt-4 space-y-4">{form.children.map((child) => <FormCard key={child.slug} form={child} nested />)}</ul>
            )}
        </li>
    );
}

export default function Catalogue({ sessionName, schools, openCount, applicationFee, applicationFeeFrom }) {
    const first = schools.find((s) => s.open);
    const fee = applicationFee !== null ? formatNaira(applicationFee) : applicationFeeFrom !== null ? `from ${formatNaira(applicationFeeFrom)}` : null;

    return (
        <PublicLayout
            title="Application forms"
            description={sessionName ? `Application forms for the ${sessionName} session.` : 'Application forms.'}
            action={first ? { label: 'Start application', href: `/apply/register?school=${first.slug}` } : { label: 'See programmes', href: '/programmes', tone: 'green' }}
        >
            <section className="relative mb-6 overflow-hidden rounded-[28px] bg-forest-900 px-6 py-9 text-white sm:px-12 sm:py-12">
                <Rings className="-top-24 -right-24 size-[24rem]" />
                <p className="relative text-[15px] font-semibold text-gold-300">Admissions{sessionName ? ` · ${sessionName}` : ''}</p>
                <h1 className="relative mt-2 text-[28px] leading-tight font-semibold sm:text-[44px]">Application forms</h1>
                <p className="relative mt-3 max-w-2xl text-base text-forest-100/90 sm:text-lg">
                    {!sessionName
                        ? 'No academic session has been opened yet.'
                        : openCount > 0
                            ? `${openCount} form${openCount === 1 ? ' is' : 's are'} open for the ${sessionName} session. Open a form to see the programmes accepting applicants before you apply.`
                            : `No application form is open for the ${sessionName} session at the moment.`}
                </p>
                {fee && (
                    <p className="relative mt-5 inline-block rounded-xl bg-white/10 px-4 py-2.5 text-[15px] text-forest-50">
                        <strong className="text-gold-300">Application form: {fee}</strong>
                        <span className="ml-2">paid online when you apply</span>
                    </p>
                )}
            </section>

            {schools.length > 0 ? (
                <ul className="space-y-4">
                    {schools.map((form) => <FormCard key={form.slug} form={form} />)}
                </ul>
            ) : (
                <div className="rounded-[22px] border border-sand bg-white p-6 sm:p-7">
                    <h2 className="text-2xl font-semibold text-forest-950">Applications are closed</h2>
                    <p className="mt-2 text-[15px] text-muted">New application forms will appear here as soon as they open. Applicants who have already started can still sign in to check their application.</p>
                </div>
            )}

            <p className="mt-6 text-[15px] text-muted">
                Already started an application? <Link href="/apply/login" className="font-semibold text-forest-800 underline underline-offset-2">Sign in</Link>
                <span className="mx-2" aria-hidden>·</span>
                Not sure which programme? <Link href="/programmes" className="font-semibold text-forest-800 underline underline-offset-2">Compare programmes</Link>
            </p>
        </PublicLayout>
    );
}
