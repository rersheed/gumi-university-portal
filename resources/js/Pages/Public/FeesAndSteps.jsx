import { Link } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import PublicLayout, { Rings } from '@/Layouts/PublicLayout';
import { formatNaira } from '@/lib/format';

const card = 'rounded-[22px] border border-sand bg-white p-6 sm:p-7';

const range = (r) => {
    if (!r) return null;
    return r.min === r.max ? formatNaira(r.min) : `${formatNaira(r.min)} – ${formatNaira(r.max)}`;
};

/** Editable page text: one line per bullet. */
function Bullets({ text }) {
    const items = (text || '').split('\n').map((l) => l.replace(/^[•\-*\d.)\s]+/, '').trim()).filter(Boolean);
    return (
        <ul className="mt-4 list-disc space-y-2 pl-5 text-[15px] leading-relaxed marker:text-forest-700">
            {items.map((i) => <li key={i}>{i}</li>)}
        </ul>
    );
}

export default function FeesAndSteps({ session, steps, faculties, applicationFee, applicationFeeFrom, acceptanceFee, acceptanceFeeFrom, requirements, checklist, keyDates = [], usesUtme }) {
    const appFee = applicationFee !== null ? formatNaira(applicationFee) : applicationFeeFrom !== null ? `from ${formatNaira(applicationFeeFrom)}` : null;
    const accFee = acceptanceFee !== null ? formatNaira(acceptanceFee) : acceptanceFeeFrom !== null ? `from ${formatNaira(acceptanceFeeFrom)}` : null;
    // Amounts go into steps 3 and 5 when the Bursary has set them.
    const withAmounts = steps.map(([title, text], i) => [
        i === 2 && appFee ? `Pay ${appFee.replace(/^from /, '')} and fill the form` : title,
        i === 4 && accFee ? `${text.replace(/\.$/, '')} (${accFee}).` : text,
    ]);

    return (
        <PublicLayout title="Fees and how to apply" description={`What you pay and every step to admission${session ? ` for the ${session} session` : ''}.`}>
            <h1 className="text-[28px] font-semibold text-forest-950 sm:text-[44px]">Fees and how to apply</h1>
            <p className="mt-2 max-w-3xl text-base text-muted sm:text-lg">
                Everything you'll pay and every step, from {usesUtme ? 'JAMB' : 'choosing a programme'} to your first day.
                {session && <> Figures are for the {session} session and are set by the Bursary.</>}
            </p>

            <section className="relative mt-7 overflow-hidden rounded-[28px] bg-forest-900 p-6 text-white sm:p-10" aria-labelledby="steps">
                <Rings className="-right-28 -bottom-28 size-[24rem]" />
                <h2 id="steps" className="relative text-2xl font-semibold sm:text-[32px]">Six steps to admission</h2>
                <ol className="relative mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {withAmounts.map(([title, text], i) => (
                        <li key={title} className="rounded-2xl bg-white/[0.07] p-5">
                            <span className="flex size-10 items-center justify-center rounded-xl bg-mustard text-lg font-semibold text-mustard-ink">{i + 1}</span>
                            <p className="mt-3 text-[17px] font-semibold">{title}</p>
                            <p className="mt-1 text-[15px] leading-relaxed text-forest-100/90">{text}</p>
                        </li>
                    ))}
                </ol>
            </section>

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start">
                <section className={card} aria-labelledby="by-faculty">
                    <h2 id="by-faculty" className="text-2xl font-semibold text-forest-950 sm:text-[28px]">School fees by faculty</h2>
                    <p className="mt-1 text-sm text-muted">Per session, for new students. Each programme page shows its exact fees.</p>
                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full min-w-[30rem] text-left text-[15px]">
                            <thead>
                                <tr className="border-b border-sand text-sm text-muted">
                                    <th className="py-2 pr-4 font-medium">Faculty</th>
                                    <th className="py-2 pr-4 text-right font-medium">Kaduna indigene</th>
                                    <th className="py-2 text-right font-medium">Other states</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-sand">
                                {faculties.map((f) => (
                                    <tr key={f.id}>
                                        <td className="py-3 pr-4">{f.name}</td>
                                        <td className="py-3 pr-4 text-right tabular-nums">{range(f.school_fees.indigene) ?? <span className="text-muted">To be announced</span>}</td>
                                        <td className="py-3 text-right tabular-nums">{range(f.school_fees.non_indigene) ?? <span className="text-muted">To be announced</span>}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>

                <div className="space-y-6">
                    {(appFee || accFee) && (
                        <section className={card} aria-labelledby="one-off">
                            <h2 id="one-off" className="text-xl font-semibold text-forest-950">One-off fees</h2>
                            <dl className="mt-3 divide-y divide-sand">
                                {appFee && (
                                    <div className="flex items-start justify-between gap-4 py-3">
                                        <dt><span className="block text-[15px]">Application (screening) form</span><span className="text-sm text-muted">When you apply</span></dt>
                                        <dd className="text-xl font-semibold tabular-nums">{appFee}</dd>
                                    </div>
                                )}
                                {accFee && (
                                    <div className="flex items-start justify-between gap-4 py-3">
                                        <dt><span className="block text-[15px]">Acceptance fee</span><span className="text-sm text-muted">Once, after you're offered admission</span></dt>
                                        <dd className="text-xl font-semibold tabular-nums">{accFee}</dd>
                                    </div>
                                )}
                            </dl>
                        </section>
                    )}

                    <section className={card} aria-labelledby="pay">
                        <h2 id="pay" className="text-xl font-semibold text-forest-950">How to pay</h2>
                        <p className="mt-2 text-[15px] leading-relaxed text-muted">
                            Pay only inside your account on this portal, by card or bank transfer. Every payment gives a receipt with a QR code anyone can check.
                        </p>
                        <p className="mt-4 rounded-xl bg-alert-50 px-4 py-3 text-[15px] font-medium text-alert-800">SAGU never asks you to pay into a personal account.</p>
                    </section>

                    {keyDates.length > 0 && (
                        <section className={card} aria-labelledby="dates">
                            <h2 id="dates" className="text-xl font-semibold text-forest-950">Key dates</h2>
                            <ul className="mt-3 divide-y divide-sand">
                                {keyDates.map((d) => (
                                    <li key={d.title} className="flex gap-3 py-3">
                                        <CalendarDays className="mt-0.5 size-5 shrink-0 text-forest-700" aria-hidden />
                                        <span><span className="block text-[15px] font-medium">{d.title}</span><span className="text-sm text-muted">{d.starts_on}{d.ends_on && d.ends_on !== d.starts_on ? ` – ${d.ends_on}` : ''}</span></span>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>
            </div>

            <div className="mt-6 grid gap-6 md:grid-cols-2">
                {requirements && (
                    <section className={card} aria-labelledby="general">
                        <h2 id="general" className="text-2xl font-semibold text-forest-950 sm:text-[28px]">General requirements</h2>
                        <Bullets text={requirements} />
                        <Link href="/programmes" className="mt-4 inline-flex min-h-11 items-center font-medium text-forest-800 underline underline-offset-2">See each programme's requirements</Link>
                    </section>
                )}
                {checklist && (
                    <section className={card} aria-labelledby="bring">
                        <h2 id="bring" className="text-2xl font-semibold text-forest-950 sm:text-[28px]">Bring to screening</h2>
                        <Bullets text={checklist} />
                    </section>
                )}
            </div>
        </PublicLayout>
    );
}
