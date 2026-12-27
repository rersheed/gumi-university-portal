import { useForm, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { CreditCard, GraduationCap, MapPin, Monitor } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';

const card = 'rounded-[22px] border border-sand bg-white p-6 sm:p-7';
const tel = (n) => `tel:${String(n).replace(/[^\d+]/g, '')}`;
const whatsapp = (n) => `https://wa.me/${String(n).replace(/\D/g, '')}`;

function Office({ icon: Icon, tone, name, about, phone, phoneLabel = 'Call', email, whatsappNumber }) {
    const links = [
        phone && { href: tel(phone), text: phone, short: phoneLabel },
        whatsappNumber && { href: whatsapp(whatsappNumber), text: `WhatsApp ${whatsappNumber}`, short: 'WhatsApp' },
        email && { href: `mailto:${email}`, text: email, short: 'Email' },
    ].filter(Boolean);

    return (
        <section className={clsx(card, 'flex items-center gap-4 sm:block')}>
            <span className={clsx('flex size-12 shrink-0 items-center justify-center rounded-2xl', tone)}><Icon className="size-5 text-forest-900" aria-hidden /></span>
            <div className="min-w-0 flex-1 sm:mt-4">
                <h2 className="text-lg font-semibold text-forest-950 sm:text-xl">{name}</h2>
                <p className="text-[15px] text-muted">{about}</p>
                {/* Desktop: every contact in full */}
                <div className="mt-3 hidden space-y-1 sm:block">
                    {links.map((l) => <a key={l.href} href={l.href} className="block min-h-6 text-[15px] font-medium text-forest-800 hover:underline">{l.text}</a>)}
                    {links.length === 0 && <p className="text-sm text-muted">Contact details will be added soon.</p>}
                </div>
            </div>
            {/* Phones: the first way to reach them, as a button */}
            {links[0] && <a href={links[0].href} className="flex min-h-11 shrink-0 items-center px-2 font-semibold text-forest-800 sm:hidden">{links[0].short}</a>}
        </section>
    );
}

export default function Contact({ site = {}, topics, faqs = [] }) {
    const { university, flash } = usePage().props;
    const form = useForm({ name: '', email: '', jamb_reg_no: '', topic: topics[0]?.value || '', message: '', website: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const submit = (e) => {
        e.preventDefault();
        form.post('/contact', { preserveScroll: true, onSuccess: () => form.reset() });
    };
    const field = 'min-h-12 w-full rounded-[14px] border border-sand bg-white px-4 text-base focus:border-forest-600 focus:outline-none aria-[invalid=true]:border-torch-600';

    return (
        <PublicLayout title="Contact" description="Contact the admissions office, the bursary or the portal help desk, or send a question.">
            <h1 className="text-[28px] font-semibold text-forest-950 sm:text-[44px]">Talk to us</h1>
            <p className="mt-2 text-base text-muted sm:text-lg">Pick the office that matches your question and you'll get an answer faster.</p>

            <div className="mt-6 grid gap-4 md:grid-cols-3">
                <Office icon={GraduationCap} tone="bg-forest-50" name="Admissions office" about="Programmes, requirements, screening, admission lists" phone={site.admissions_phone} email={site.admissions_email} />
                <Office icon={CreditCard} tone="bg-gold-soft" name="Bursary" about="Payments that failed, wrong amounts, receipts" phone={site.bursary_phone} email={site.bursary_email} />
                <Office icon={Monitor} tone="bg-forest-50" name="Portal help desk (ICT)" about="Can't sign in, page errors, upload problems" phone={site.ict_phone} whatsappNumber={site.ict_whatsapp} email={site.ict_email} />
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-2 lg:items-start">
                <section className="rounded-[22px] bg-forest-900 p-6 text-white sm:p-8" aria-labelledby="visit">
                    <h2 id="visit" className="text-2xl font-semibold sm:text-[28px]">Visit us</h2>
                    {site.map_url && (
                        <a href={site.map_url} target="_blank" rel="noreferrer" className="mt-5 flex min-h-40 items-center justify-center gap-2 rounded-2xl border border-dashed border-white/25 bg-forest-800/50 text-forest-100 hover:bg-forest-800/70">
                            <MapPin className="size-5" aria-hidden /> Open the campus map
                        </a>
                    )}
                    <div className="mt-6 grid gap-5 sm:grid-cols-2">
                        <div>
                            <p className="font-semibold">Main campus</p>
                            <p className="mt-1 text-forest-100/90">{site.address || university.address}</p>
                        </div>
                        {site.office_hours && (
                            <div>
                                <p className="font-semibold">Office hours</p>
                                <p className="mt-1 text-forest-100/90">{site.office_hours}</p>
                            </div>
                        )}
                    </div>
                    {site.map_url && <a href={site.map_url} target="_blank" rel="noreferrer" className="mt-5 inline-flex min-h-11 items-center font-semibold text-gold-300 underline underline-offset-2">Get directions</a>}
                </section>

                <section className={card} aria-labelledby="ask">
                    <h2 id="ask" className="text-2xl font-semibold text-forest-950 sm:text-[28px]">Send a question</h2>
                    <p className="mt-1 text-[15px] text-muted">We reply by email, usually within two working days.</p>
                    <form className="mt-5 space-y-4" onSubmit={submit} noValidate>
                        {/* Hidden from people; bots fill it in. */}
                        <div className="hidden" aria-hidden>
                            <label>Website <input type="text" name="website" tabIndex={-1} autoComplete="off" value={form.data.website} onChange={set('website')} /></label>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label htmlFor="c-name" className="mb-1.5 block text-[15px] font-medium">Full name</label>
                                <input id="c-name" className={field} value={form.data.name} onChange={set('name')} autoComplete="name" aria-invalid={!!form.errors.name} required />
                                {form.errors.name && <p className="mt-1 text-sm text-torch-700">{form.errors.name}</p>}
                            </div>
                            <div>
                                <label htmlFor="c-email" className="mb-1.5 block text-[15px] font-medium">Email</label>
                                <input id="c-email" type="email" className={field} value={form.data.email} onChange={set('email')} autoComplete="email" aria-invalid={!!form.errors.email} required />
                                {form.errors.email && <p className="mt-1 text-sm text-torch-700">{form.errors.email}</p>}
                            </div>
                        </div>
                        <div>
                            <label htmlFor="c-jamb" className="mb-1.5 block text-[15px] font-medium">JAMB reg. no. or application number (if you have one)</label>
                            <input id="c-jamb" className={field} value={form.data.jamb_reg_no} onChange={set('jamb_reg_no')} aria-invalid={!!form.errors.jamb_reg_no} />
                            {form.errors.jamb_reg_no && <p className="mt-1 text-sm text-torch-700">{form.errors.jamb_reg_no}</p>}
                        </div>
                        <div>
                            <label htmlFor="c-topic" className="mb-1.5 block text-[15px] font-medium">Topic</label>
                            <select id="c-topic" className={field} value={form.data.topic} onChange={set('topic')} aria-invalid={!!form.errors.topic}>
                                {topics.map((t) => <option key={t.value} value={t.value}>{t.label}</option>)}
                            </select>
                            {form.errors.topic && <p className="mt-1 text-sm text-torch-700">{form.errors.topic}</p>}
                        </div>
                        <div>
                            <label htmlFor="c-message" className="mb-1.5 block text-[15px] font-medium">Your question</label>
                            <textarea id="c-message" rows={5} className={clsx(field, 'py-3')} value={form.data.message} onChange={set('message')} aria-invalid={!!form.errors.message} required />
                            {form.errors.message && <p className="mt-1 text-sm text-torch-700">{form.errors.message}</p>}
                        </div>
                        <button type="submit" disabled={form.processing} className="inline-flex min-h-12 items-center rounded-[14px] bg-forest-800 px-7 text-base font-semibold text-white hover:bg-forest-700 disabled:opacity-60">
                            {form.processing ? 'Sending…' : 'Send question'}
                        </button>
                        {flash?.success && !form.isDirty && <p role="status" className="rounded-xl bg-forest-50 px-4 py-3 text-[15px] font-medium text-forest-900">{flash.success}</p>}
                    </form>
                </section>
            </div>

            {faqs.length > 0 && (
                <section className={clsx(card, 'mt-6')} aria-labelledby="faq">
                    <h2 id="faq" className="text-2xl font-semibold text-forest-950 sm:text-[28px]">Common questions</h2>
                    <div className="mt-4 divide-y divide-sand">
                        {faqs.map((f, i) => (
                            <details key={f.id} open={i === 0} className="group py-2">
                                <summary className="flex min-h-12 cursor-pointer items-center gap-2 text-[17px] font-medium marker:text-forest-800">{f.question}</summary>
                                <p className="pb-3 text-[15px] leading-relaxed whitespace-pre-line text-muted">{f.answer}</p>
                            </details>
                        ))}
                    </div>
                </section>
            )}
        </PublicLayout>
    );
}
