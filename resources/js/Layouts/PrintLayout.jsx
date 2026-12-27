import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronLeft, Printer } from 'lucide-react';
import QrCode from '@/Components/QrCode';
import { Button } from '@/Components/ui';

/** A4 document with the university letterhead. The toolbar disappears when printed. */
export default function PrintLayout({ title, docTitle, backHref, children, watermark, verifyUrl }) {
    const { university } = usePage().props;
    // Demo documents must never pass for real ones, on screen or on paper.
    const mark = university.demo ? 'SAMPLE' : watermark;

    return (
        <>
            <Head title={title} />
            <div className="min-h-screen bg-paper py-6 print:bg-white print:py-0">
                <div className="no-print mx-auto mb-4 flex max-w-[52rem] items-center justify-between px-4">
                    {backHref ? (
                        <Link href={backHref} className="inline-flex items-center gap-1 text-sm font-medium text-forest-800 hover:text-forest-950">
                            <ChevronLeft className="size-4" /> Back
                        </Link>
                    ) : <span />}
                    <Button icon={Printer} onClick={() => window.print()}>Print or save as PDF</Button>
                </div>
                <article className="print-sheet relative mx-auto max-w-[52rem] overflow-hidden border border-line bg-white px-8 py-10 shadow-sm sm:px-12">
                    {mark && (
                        <span className="pointer-events-none absolute inset-0 flex items-center justify-center font-serif text-8xl font-bold text-forest-900/10 -rotate-[24deg] select-none" aria-hidden>
                            {mark}
                        </span>
                    )}
                    <header className="relative flex items-center gap-5 border-b-2 border-forest-800 pb-5">
                        <img src="/images/logo.png" alt="" className="h-20 w-auto" />
                        <div className="flex-1 text-center">
                            <p className="font-serif text-2xl font-semibold tracking-wide text-forest-900 uppercase">{university.name}</p>
                            {university.motto && <p className="mt-0.5 font-serif text-sm text-muted italic">({university.motto})</p>}
                            <p className="mt-0.5 text-xs text-muted">{university.address}</p>
                        </div>
                        {verifyUrl ? (
                            <div className="flex w-24 flex-col items-center text-center">
                                <QrCode value={verifyUrl} size={80} />
                                <span className="mt-1 text-[10px] leading-tight text-muted">Scan to verify</span>
                            </div>
                        ) : <span className="w-20" aria-hidden />}
                    </header>
                    {docTitle && <h1 className="relative mt-6 text-center font-serif text-xl font-semibold text-forest-950">{docTitle}</h1>}
                    <div className="relative mt-6">{children}</div>
                    {verifyUrl && (
                        <footer className="relative mt-10 border-t border-line pt-3 text-[10px] leading-snug text-muted">
                            Check this document is genuine by scanning the QR code or opening <span className="break-all text-ink">{verifyUrl}</span>.
                            Any change to this printout will not change what the verification page shows.
                        </footer>
                    )}
                </article>
            </div>
        </>
    );
}
