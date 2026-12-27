import { usePage } from '@inertiajs/react';
import PrintLayout from '@/Layouts/PrintLayout';

/** Acknowledgement slip: proof the application was received. Basic details only; the full record is the application form. */
export default function Acknowledgement({ slip, verifyUrl }) {
    const { university } = usePage().props;
    const rows = [
        ['Application number', slip.application_no],
        ['Name', slip.name],
        ['Session', slip.session],
        ['Application form', slip.form],
        ['Mode of entry', slip.entry_mode],
        ['Programme applied for', slip.programme],
        ['Email', slip.email],
        ['Phone', slip.phone],
        ['Submitted on', slip.submitted_at],
    ].filter(([, v]) => v);

    return (
        <PrintLayout title="Acknowledgement slip" docTitle="Application acknowledgement slip" backHref="/apply" verifyUrl={verifyUrl}>
            <div className="flex items-start gap-6">
                <dl className="grid flex-1 grid-cols-[11rem_1fr] gap-y-2 text-sm">
                    {rows.map(([k, v]) => (
                        <div key={k} className="contents">
                            <dt className="text-muted">{k}</dt>
                            <dd className="font-semibold text-forest-950">{v}</dd>
                        </div>
                    ))}
                </dl>
                <div className="flex h-32 w-28 shrink-0 items-center justify-center overflow-hidden border border-line bg-paper text-xs text-muted">
                    {slip.photo_url ? <img src={slip.photo_url} alt="" className="size-full object-cover" /> : 'Photo'}
                </div>
            </div>

            <div className="mt-8 rounded-md border border-forest-800/30 bg-forest-50 p-4 text-sm leading-relaxed print:bg-white">
                <p>
                    This is to acknowledge that {university.name} has received your application.
                    Keep this slip and quote your application number in any enquiry.
                </p>
                <p className="mt-2">
                    This slip is not an offer of admission. Follow the progress of your screening in the Admissions portal,
                    where any offer and the admission letter will appear.
                </p>
            </div>
        </PrintLayout>
    );
}
