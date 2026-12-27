import ApplicationRecord from '@/Components/ApplicationRecord';
import { Panel } from '@/Components/ui';
import PrintLayout from '@/Layouts/PrintLayout';

/**
 * The printed application form: the same record the applicant saw on the preview page, followed by
 * the declarations they accepted when submitting and a signature line.
 */
export default function ApplicationForm({ applicant, olevels, alevels, referees, sections, documents, payments, statements = [], verifyUrl }) {
    return (
        <PrintLayout title="Application form" docTitle={`Application form, ${applicant.session} session`} backHref="/apply" verifyUrl={verifyUrl}>
            <p className="mb-4 text-center text-sm text-muted">{applicant.application_no} · {applicant.session}{applicant.submitted_at ? ` · Submitted ${applicant.submitted_at}` : ''}</p>

            <ApplicationRecord applicant={applicant} olevels={olevels} alevels={alevels} referees={referees} sections={sections} documents={documents} payments={payments} print />

            <Panel title="Declarations accepted on submission" className="mt-4 break-inside-avoid">
                <ul className="space-y-3 text-sm">
                    {statements.map((s) => (
                        <li key={s.key}>
                            <span className="font-semibold text-forest-950">✓ {s.title}</span>
                            <p className="mt-0.5 leading-relaxed text-ink/80">{s.body}</p>
                        </li>
                    ))}
                </ul>
                <div className="mt-10 grid grid-cols-2 gap-10 text-sm">
                    <p className="border-t border-ink pt-1">Applicant's signature and date</p>
                    <p className="border-t border-ink pt-1">For office use</p>
                </div>
            </Panel>
        </PrintLayout>
    );
}
