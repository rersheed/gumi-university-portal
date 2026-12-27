import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import clsx from 'clsx';
import { Camera, ExternalLink, KeyRound, Pencil } from 'lucide-react';
import { Alert, Avatar, Badge, Button, Checkbox, Details, Dialog, Input, PageHeader, Panel, Select, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { AlevelResults, ContactPerson, RefereeList } from '@/Components/ApplicantExtras';
import { sentence } from '@/lib/format';

const credit = (g) => ['A1', 'B2', 'B3', 'C4', 'C5', 'C6'].includes(g);

function RecordDialog({ applicant, record, programmes, onClose }) {
    const form = useForm({ ...record, other_names: record.other_names || '', jamb_no: record.jamb_no || '', jamb_score: record.jamb_score ?? '', programme_id: record.programme_id || '', reopen: false, reason: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const canReopen = ['submitted', 'under_review'].includes(applicant.status);
    return (
        <Dialog open size="lg" onClose={onClose} title="Correct applicant record" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.put(`/staff/admissions/${applicant.id}/record`, { preserveScroll: true, onSuccess: onClose })}>Save record</Button></>}>
            <div className="grid gap-4 sm:grid-cols-3">
                <Input label="Surname" value={form.data.surname} onChange={set('surname')} error={form.errors.surname} required />
                <Input label="First name" value={form.data.first_name} onChange={set('first_name')} error={form.errors.first_name} required />
                <Input label="Other names" value={form.data.other_names} onChange={set('other_names')} />
                <Input className="sm:col-span-2" label="Email" type="email" value={form.data.email} onChange={set('email')} error={form.errors.email} hint="The applicant signs in with this." required />
                <Input label="Phone" value={form.data.phone} onChange={set('phone')} error={form.errors.phone} required />
                <Input label="JAMB number" value={form.data.jamb_no} onChange={set('jamb_no')} error={form.errors.jamb_no} />
                <Input label="JAMB score" type="number" value={form.data.jamb_score} onChange={set('jamb_score')} error={form.errors.jamb_score} />
                <Select label="Programme" value={form.data.programme_id} onChange={set('programme_id')} options={programmes.map((p) => ({ value: p.id, label: `${p.award} ${p.name}` }))} />
                <Input className="sm:col-span-3" label="Reason for the change" value={form.data.reason} onChange={set('reason')} error={form.errors.reason} hint="Recorded in the audit log." required />
            </div>
            {canReopen && (
                <div className="mt-5 rounded-md bg-gold-50 p-4">
                    <Checkbox label="Re-open the form so the applicant can fix their own details and documents" checked={form.data.reopen} onChange={(e) => form.setData('reopen', e.target.checked)} />
                    <p className="mt-1 pl-6 text-xs text-muted">They will need to submit again. Screening decisions already made stay on record.</p>
                </div>
            )}
        </Dialog>
    );
}

const tone = { approved: 'border-forest-700 bg-forest-50 text-forest-900', query: 'border-gold-500 bg-gold-50', rejected: 'border-torch-600 bg-torch-50 text-torch-700' };

/** One screening check: its status, who decided it, and a decision form if this member holds it and it is open. */
function Check({ applicant, check, programmes }) {
    const form = useForm({ stage: check.key, decision: 'approved', comment: '', programme_id: applicant.programme_id || '' });
    const isAdmission = check.key === 'admissions';
    const [deciding, setDeciding] = useState(false);

    return (
        <li className="px-5 py-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <span className="font-semibold text-forest-950">{check.label}</span>
                {check.decision ? <Badge status={check.decision}>{sentence(check.decision)}</Badge>
                    : check.open ? <Badge tone="gold">Open</Badge>
                        : <Badge tone="grey">Waiting</Badge>}
            </div>
            {check.covers.length > 0 && <p className="mt-0.5 text-xs text-muted">Covers: {check.covers.join(', ')}</p>}
            {check.by && <p className="mt-1 text-xs text-muted">{sentence(check.decision)} by {check.by}, {check.at}</p>}
            {check.comment && check.decision !== 'approved' && <p className="mt-1 text-sm">{check.comment}</p>}
            {!check.open && !check.decision && check.waiting_on.length > 0 && <p className="mt-1 text-xs text-muted">Opens after: {check.waiting_on.join(', ')}</p>}

            {check.open && check.mine && !deciding && (
                <Button size="sm" className="mt-3" onClick={() => setDeciding(true)}>{check.decision ? 'Decide again' : 'Record decision'}</Button>
            )}
            {check.open && check.mine && deciding && (
                <form className="mt-3 space-y-3" onSubmit={(e) => { e.preventDefault(); form.post(`/staff/admissions/${applicant.id}/review`, { preserveScroll: true }); }}>
                    <fieldset className="grid grid-cols-3 gap-2">
                        {[['approved', isAdmission ? 'Admit' : 'Approve'], ['query', 'Query'], ['rejected', isAdmission ? 'Do not admit' : 'Reject']].map(([v, l]) => (
                            <label key={v} className={clsx('cursor-pointer rounded-md border px-2 py-2 text-center text-sm font-semibold', form.data.decision === v ? tone[v] : 'border-line')}>
                                <input type="radio" className="sr-only" value={v} checked={form.data.decision === v} onChange={() => form.setData('decision', v)} />
                                {l}
                            </label>
                        ))}
                    </fieldset>
                    {isAdmission && form.data.decision === 'approved' && (
                        <Select label="Admit into" value={form.data.programme_id} onChange={(e) => form.setData('programme_id', e.target.value)} options={programmes.map((p) => ({ value: p.id, label: `${p.award} ${p.name}` }))} hint="Change this to offer a different programme." />
                    )}
                    <Textarea label={form.data.decision === 'approved' ? 'Comment (optional)' : 'Reason, shown to the applicant'} value={form.data.comment} onChange={(e) => form.setData('comment', e.target.value)} error={form.errors.comment} />
                    <div className="flex gap-2">
                        <Button type="submit" variant={form.data.decision === 'rejected' ? 'danger' : 'primary'} loading={form.processing}>Save decision</Button>
                        <Button type="button" variant="ghost" onClick={() => setDeciding(false)}>Cancel</Button>
                    </div>
                </form>
            )}
        </li>
    );
}

export default function Show({ applicant, olevels, alevels = null, referees = null, documents, wholeApplication, checks, reviews, programmes, canEditRecord, canReleasePhoto, record, allProgrammes }) {
    const [editing, setEditing] = useState(false);
    const credits = olevels ? new Set(olevels.flatMap((s) => s.results.filter((r) => credit(r.grade)).map((r) => r.subject))).size : 0;
    const label = Object.fromEntries(checks.map((c) => [c.key, c.label]));
    const groups = checks.map((c) => ({ ...c, docs: documents.filter((d) => d.check === c.key) })).filter((c) => c.docs.length > 0);

    return (
        <PortalLayout title={applicant.full_name}>
            <PageHeader
                back={{ href: '/staff/admissions', label: 'All applications' }}
                title={applicant.full_name}
                description={`${applicant.application_no}${applicant.jamb_no ? `, JAMB ${applicant.jamb_no}` : ''}, ${applicant.entry_mode}`}
                actions={
                    <>
                        <Badge status={applicant.status} className="text-sm">{sentence(applicant.status)}</Badge>
                        {canReleasePhoto && applicant.photo_url && (
                            <Button variant="secondary" icon={Camera} onClick={() => {
                                const reason = prompt('Release the locked passport photo so the applicant can upload a new one. Reason:');
                                if (reason) router.post(`/staff/admissions/${applicant.id}/release-photo`, { reason }, { preserveScroll: true });
                            }}>Release photo</Button>
                        )}
                        {canEditRecord && (
                            <>
                                <Button variant="secondary" icon={KeyRound} onClick={() => confirm('Issue a new temporary password for this applicant?') && router.post(`/staff/admissions/${applicant.id}/reset-password`, {}, { preserveScroll: true })}>Reset password</Button>
                                <Button icon={Pencil} onClick={() => setEditing(true)}>Correct record</Button>
                            </>
                        )}
                    </>
                }
            />

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_26rem]">
                <div className="space-y-6">
                    <Panel>
                        <div className="flex flex-wrap gap-5">
                            <Avatar src={applicant.photo_url} initials={applicant.full_name.slice(0, 1)} size="xl" className="rounded-md!" />
                            <div className="min-w-0 flex-1">
                                <Details items={[
                                    ['Programme applied for', applicant.programme], ['Department', applicant.department],
                                    ['Sex', sentence(applicant.gender || '')], ['Date of birth', applicant.date_of_birth],
                                    ['Nationality', applicant.nationality], ['Country of residence', applicant.country_of_residence],
                                    ['State and LGA', applicant.origin || '—'], ['Phone', applicant.phone],
                                    ['Email', applicant.email], ['Submitted', applicant.submitted_at],
                                ]} />
                            </div>
                        </div>
                        {!applicant.application_fee_paid && <Alert tone="red" className="mt-4">No application fee payment is recorded for this applicant.</Alert>}
                    </Panel>

                    <div className="grid gap-6 md:grid-cols-2">
                        <Panel title="Next of kin"><ContactPerson person={applicant.next_of_kin} /></Panel>
                        {applicant.guardian && <Panel title="Parent or guardian"><ContactPerson person={applicant.guardian} /></Panel>}
                    </div>

                    {!wholeApplication && (
                        <Alert>You can see the documents for the checks you perform only.</Alert>
                    )}

                    {olevels && (
                        <Panel title="O'level results" description={`${credits} distinct subjects at credit level`}>
                            <div className="grid gap-6 md:grid-cols-2">
                                {olevels.map((s, i) => (
                                    <div key={i}>
                                        <p className="mb-2 text-sm font-semibold">{s.exam} <span className="font-normal text-muted">({s.exam_number})</span></p>
                                        {(s.centre_name || s.centre_number) && <p className="-mt-1 mb-2 text-xs text-muted">Centre: {[s.centre_name, s.centre_number && `(${s.centre_number})`].filter(Boolean).join(' ')}</p>}
                                        <table className="ledger">
                                            <tbody>
                                                {s.results.map((r) => (
                                                    <tr key={r.subject}>
                                                        <td>{r.subject}</td>
                                                        <td className={clsx('num font-semibold', credit(r.grade) ? 'text-forest-800' : 'text-torch-600')}>{r.grade}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                ))}
                            </div>
                        </Panel>
                    )}

                    {alevels && <Panel title="A-level results"><AlevelResults sittings={alevels} /></Panel>}
                    {referees && <Panel title="Referees"><RefereeList referees={referees} /></Panel>}

                    <Panel title="Documents" padded={false}>
                        {groups.length === 0 ? <p className="px-5 py-3 text-sm text-muted">No documents for you to see.</p> : groups.map((g) => (
                            <div key={g.key} className="border-b border-line last:border-0">
                                <p className="bg-paper px-5 py-2 text-xs font-semibold tracking-wide text-forest-800 uppercase">{label[g.key]}</p>
                                <ul className="divide-y divide-line">
                                    {g.docs.map((d) => (
                                        <li key={d.url} className="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                            <span><span className="font-medium">{d.label}</span><span className="block text-xs text-muted">{d.name}</span></span>
                                            <a href={d.url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 font-semibold text-forest-800 hover:underline">View <ExternalLink className="size-3.5" /></a>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </Panel>
                </div>

                <aside className="space-y-6">
                    {applicant.admitted_programme && <Alert tone="green" title="Offered admission">{applicant.admitted_programme}</Alert>}

                    <Panel title="Screening checklist" description="Each check is decided by the staff given access to it." padded={false}>
                        <ul className="divide-y divide-line">
                            {checks.map((c) => <Check key={c.key} applicant={applicant} check={c} programmes={programmes} />)}
                        </ul>
                    </Panel>

                    <Panel title="Screening history" padded={reviews.length === 0}>
                        {reviews.length === 0 ? <p className="text-sm text-muted">No decisions yet.</p> : (
                            <ul className="divide-y divide-line">
                                {reviews.map((r, i) => (
                                    <li key={i} className="px-5 py-3 text-sm">
                                        <div className="flex items-center justify-between gap-2"><span className="font-semibold">{r.stage}</span><Badge status={r.decision}>{sentence(r.decision)}</Badge></div>
                                        <p className="text-xs text-muted">{r.by}, {r.at}</p>
                                        {r.comment && <p className="mt-1">{r.comment}</p>}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </aside>
            </div>
            {editing && <RecordDialog applicant={applicant} record={record} programmes={allProgrammes} onClose={() => setEditing(false)} />}
        </PortalLayout>
    );
}
