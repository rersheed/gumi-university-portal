import clsx from 'clsx';
import { AlevelResults, ContactPerson, RefereeList } from '@/Components/ApplicantExtras';
import { Badge, Button, Panel } from '@/Components/ui';
import { money, sentence } from '@/lib/format';

function Facts({ rows }) {
    return (
        <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2 print:grid-cols-2">
            {rows.filter(([, value]) => value).map(([label, value]) => (
                <div key={label}>
                    <dt className="text-xs text-muted">{label}</dt>
                    <dd className="text-sm font-medium text-forest-950">{value}</dd>
                </div>
            ))}
        </dl>
    );
}

/**
 * The application record: the preview page and the printed application form both render this,
 * so the printout is exactly what the applicant reviewed. On paper, edit buttons and file links are left out.
 */
export default function ApplicationRecord({ applicant, olevels, alevels = [], referees = [], sections = {}, documents, payments, editable = false, print = false }) {
    const on = (key) => sections[key]?.mode && sections[key].mode !== 'off';
    const section = clsx(print && 'break-inside-avoid');

    return (
        <div className={clsx('space-y-6', print && 'space-y-4')}>
            <Panel title="Personal records" className={section}>
                <div className="flex flex-wrap gap-6">
                    <div className="flex h-32 w-28 shrink-0 items-center justify-center overflow-hidden border border-line bg-paper text-xs text-muted">
                        {applicant.photo_url ? <img src={applicant.photo_url} alt="" className="size-full object-cover" /> : 'No photo'}
                    </div>
                    <div className="min-w-0 flex-1">
                        <Facts rows={[
                            ['Name', applicant.name],
                            ['Sex', applicant.gender ? sentence(applicant.gender) : null],
                            ['Date of birth', applicant.date_of_birth],
                            ['Phone', applicant.phone],
                            ['Email', applicant.email],
                            ['Nationality', applicant.nationality],
                            ['Country of residence', applicant.country_of_residence],
                            ['State of origin', applicant.state],
                            ['LGA', applicant.lga],
                            ['Contact address', applicant.address],
                        ]} />
                    </div>
                </div>
            </Panel>

            <Panel title="Next of kin" className={section} actions={editable && !print && <Button size="sm" variant="secondary" href="/apply/details">Edit</Button>}>
                <ContactPerson person={applicant.next_of_kin} />
            </Panel>

            {on('guardian') && (
                <Panel title="Parent or guardian" className={section}>
                    <ContactPerson person={applicant.guardian} />
                </Panel>
            )}

            <Panel title="Programme" className={section}>
                <Facts rows={[
                    ['Form', applicant.school],
                    ['Mode of entry', applicant.entry_mode],
                    ['Programme', applicant.programme],
                    ['Department', applicant.department],
                    ['Faculty', applicant.faculty],
                    ['JAMB number', applicant.jamb_no],
                    ['JAMB score', applicant.jamb_score],
                ]} />
            </Panel>

            <Panel title="Educational records" className={section}>
                {olevels.length === 0 ? <p className="text-sm text-muted">No O'level results yet.</p> : (
                    <div className="grid gap-6 sm:grid-cols-2 print:grid-cols-2">
                        {olevels.map((sitting, i) => (
                            <div key={i}>
                                <p className="mb-2 text-sm font-semibold text-forest-950">Sitting {i + 1}: {sitting.exam} <span className="font-normal text-muted">({sitting.exam_number})</span></p>
                                {(sitting.centre_name || sitting.centre_number) && <p className="-mt-1 mb-2 text-xs text-muted">Centre: {[sitting.centre_name, sitting.centre_number && `(${sitting.centre_number})`].filter(Boolean).join(' ')}</p>}
                                <ul className="divide-y divide-line text-sm">
                                    {sitting.results.map((result) => (
                                        <li key={result.subject} className="flex justify-between gap-3 py-1.5">
                                            <span>{result.subject}</span>
                                            <span className="font-semibold">{result.grade}</span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                )}
            </Panel>

            <Panel title="Payment records" padded={payments.length === 0} className={section}>
                {payments.length === 0 ? <p className="text-sm text-muted">No payments yet.</p> : (
                    <ul className="divide-y divide-line">
                        {payments.map((payment) => (
                            <li key={payment.reference} className="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                                <span>
                                    <span className="block font-medium text-forest-950">{payment.purpose}</span>
                                    <span className="text-xs text-muted">{payment.reference}{payment.paid_at ? ` · ${payment.paid_at}` : ''}</span>
                                </span>
                                <span className="flex items-center gap-3">
                                    <span className="tabular-nums">{money(payment.amount_paid)} of {money(payment.amount)}</span>
                                    <Badge status={payment.status}>{sentence(payment.status)}</Badge>
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>

            {on('alevels') && (
                <Panel title="A-level results" className={section}>
                    <AlevelResults sittings={alevels} />
                </Panel>
            )}

            {on('referees') && (
                <Panel title="Referees" className={section}>
                    <RefereeList referees={referees} />
                </Panel>
            )}

            <Panel title="Uploaded documents" className={section}>
                <ul className="divide-y divide-line text-sm">
                    {documents.map((document) => (
                        <li key={document.label} className="flex items-center justify-between gap-3 py-2">
                            <span>
                                <span className="block font-medium text-forest-950">{document.label}</span>
                                <span className="text-xs text-muted">{document.name || 'Not uploaded'}</span>
                            </span>
                            {document.url && !print && <a href={document.url} className="font-semibold text-forest-800 hover:underline" target="_blank" rel="noreferrer">View</a>}
                        </li>
                    ))}
                </ul>
            </Panel>
        </div>
    );
}
