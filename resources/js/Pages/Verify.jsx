import { Head, Link, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { CircleAlert, ShieldCheck, ShieldX } from 'lucide-react';
import { Crest } from '@/Layouts/Brand';

/** Opened by scanning the QR code on a SAGU document. Public: no sign-in needed. */
export default function Verify({ valid, document, details, warning, photoUrl, checkedAt }) {
    const { university } = usePage().props;

    return (
        <>
            <Head title={valid ? 'Document verified' : 'Document not recognised'} />
            <div className="min-h-screen bg-paper px-4 py-8 sm:py-14">
                <div className="mx-auto max-w-lg">
                    <Link href="/" className="mb-6 flex items-center gap-3">
                        <Crest size="md" />
                        <span>
                            <span className="block font-serif text-lg font-semibold text-forest-950">{university.name}</span>
                            <span className="block text-sm text-muted">Document verification</span>
                        </span>
                    </Link>

                    <section className="overflow-hidden rounded-lg border border-line bg-white shadow-sm">
                        <div className={clsx('flex items-center gap-4 px-6 py-5 text-white', valid ? 'bg-forest-800' : 'bg-torch-600')}>
                            {valid ? <ShieldCheck className="size-10 shrink-0" aria-hidden /> : <ShieldX className="size-10 shrink-0" aria-hidden />}
                            <div>
                                <h1 className="text-2xl font-semibold">{valid ? 'Genuine document' : 'Not recognised'}</h1>
                                <p className="text-sm opacity-90">{valid ? `${document} issued by ${university.short}` : 'This code was not issued by the university, or the record no longer exists.'}</p>
                            </div>
                        </div>

                        {valid && (
                            <div className="p-6">
                                {warning && (
                                    <p className="mb-5 flex items-start gap-2 rounded-md bg-gold-50 px-4 py-3 text-sm text-[#4d3b00]">
                                        <CircleAlert className="mt-0.5 size-4 shrink-0" aria-hidden /> {warning}
                                    </p>
                                )}
                                <div className="flex gap-5">
                                    <dl className="flex-1 space-y-3 text-sm">
                                        {details.map(([k, v]) => (
                                            <div key={k}>
                                                <dt className="text-xs text-muted">{k}</dt>
                                                <dd className="font-semibold text-ink">{v ?? '—'}</dd>
                                            </div>
                                        ))}
                                    </dl>
                                    {photoUrl && <img src={photoUrl} alt="Photo on record" className="h-32 w-28 shrink-0 rounded-md border border-line object-cover" onError={(e) => (e.currentTarget.style.display = 'none')} />}
                                </div>
                                <p className="mt-6 text-sm text-muted">Compare these details with the printed document. If anything differs, the printout has been altered.</p>
                            </div>
                        )}

                        {!valid && (
                            <div className="p-6 text-sm">
                                <p>Treat this document as suspect. To confirm, contact the issuing office with the document in hand.</p>
                            </div>
                        )}
                    </section>
                    <p className="mt-4 text-center text-xs text-muted">Checked {checkedAt}</p>
                </div>
            </div>
        </>
    );
}
