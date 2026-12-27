import { router, useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { KeyRound, Pencil, RotateCcw, Trash2, Unlock } from 'lucide-react';
import { useState } from 'react';
import { Alert, Avatar, Badge, Button, Details, Dialog, Input, PageHeader, Panel, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money, sentence, semesterName } from '@/lib/format';
import { SemesterSummary, SemesterTable } from '../../Student/Results';

const tabs = [['overview', 'Overview'], ['courses', 'Course registrations'], ['payments', 'Payments'], ['results', 'Results'], ['status', 'Status and access']];

function ResetDialog({ student, sessions, currentSession, onClose }) {
    const form = useForm({ session_id: currentSession.id, semester: '' });
    return (
        <Dialog open onClose={onClose} title="Reset course registration" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button variant="danger" loading={form.processing} onClick={() => form.post(`/staff/students/${student.id}/reset-registration`, { preserveScroll: true, onSuccess: onClose })}>Reset</Button></>}>
            <p className="mb-4 text-sm">Removes the student's registered courses so they can register again. Courses that already have scores are kept.</p>
            <div className="grid gap-4 sm:grid-cols-2">
                <Select label="Session" value={form.data.session_id} onChange={(e) => form.setData('session_id', e.target.value)} placeholder={false} options={sessions.map((s) => ({ value: s.id, label: s.name }))} />
                <Select label="Semester" value={form.data.semester} onChange={(e) => form.setData('semester', e.target.value)} placeholder="Both semesters" options={[{ value: 1, label: 'First' }, { value: 2, label: 'Second' }]} />
            </div>
        </Dialog>
    );
}

function AccessDialog({ student, sessions, currentSession, onClose }) {
    const form = useForm({ type: 'registration', session_id: currentSession.id, expires_at: '', note: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const help = {
        registration: 'Opens course registration for this student only, even when it is closed for everyone else (old "Open Portal for One Student").',
        fees: 'Lets the student pay school fees even though their status is not active (old "Enable Fees Payment").',
        returning: 'Sets the student back to active after a deferment or suspension, and opens fees and registration (old "Enable Returning Student").',
    };
    return (
        <Dialog open onClose={onClose} title="Grant access" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button icon={Unlock} loading={form.processing} onClick={() => form.post(`/staff/students/${student.id}/access`, { preserveScroll: true, onSuccess: onClose })}>Grant</Button></>}>
            <div className="space-y-4">
                <Select label="What to allow" value={form.data.type} onChange={set('type')} placeholder={false} options={[
                    { value: 'registration', label: 'Open course registration' }, { value: 'fees', label: 'Allow school fees payment' }, { value: 'returning', label: 'Reactivate as returning student' },
                ]} hint={help[form.data.type]} />
                <div className="grid gap-4 sm:grid-cols-2">
                    <Select label="Session" value={form.data.session_id} onChange={set('session_id')} placeholder={false} options={sessions.map((s) => ({ value: s.id, label: s.name }))} />
                    <Input label="Until (optional)" type="datetime-local" value={form.data.expires_at} onChange={set('expires_at')} error={form.errors.expires_at} />
                </div>
                <Input label="Reason" value={form.data.note} onChange={set('note')} error={form.errors.note} hint="Recorded in the audit log, e.g. late registration approved by the Registrar." required />
            </div>
        </Dialog>
    );
}

function DeleteDialog({ student, onClose }) {
    const form = useForm({ confirm: '' });
    return (
        <Dialog open onClose={onClose} title="Delete student record" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button variant="danger" loading={form.processing} onClick={() => form.delete(`/staff/students/${student.id}`, { data: form.data })}>Delete permanently</Button></>}>
            <Alert tone="red">Only delete records created by mistake. A student with payments or results cannot be deleted; set their status to withdrawn instead.</Alert>
            <Input className="mt-4" label={`Type ${student.matric_no} to confirm`} value={form.data.confirm} onChange={(e) => form.setData('confirm', e.target.value)} error={form.errors.confirm} />
        </Dialog>
    );
}

export default function Show({ student, registrations, invoices, semesters, courseRegistrations = [], registrationLog = [], overrides = [], deferments = [], discipline = [], schools = [], sessions = [], currentSession, can = {}, canEdit, programmes }) {
    const [editing, setEditing] = useState(false);
    const [dialog, setDialog] = useState(null);
    const [tab, setTab] = useState('overview');
    const form = useForm({
        matric_no: student.matric_no, surname: student.surname, first_name: student.first_name, other_names: student.other_names || '',
        gender: student.gender || '', date_of_birth: student.dob || '', email: student.email || '', phone: student.phone || '',
        status: student.status, current_level: student.current_level, programme_id: student.programme_id, residency: student.residency, reason: '',
    });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const p = student.profile || {};

    return (
        <PortalLayout title={student.matric_no}>
            <PageHeader
                back={{ href: '/staff/students', label: 'Students' }}
                title={student.full_name}
                description={`${student.matric_no}, ${student.programme}, ${student.current_level} level`}
                actions={canEdit && (
                    <>
                        <Button variant="secondary" icon={KeyRound} onClick={() => confirm('Issue a new temporary password for this student?') && router.post(`/staff/students/${student.id}/reset-password`)}>Reset password</Button>
                        <Button icon={Pencil} onClick={() => setEditing(true)}>Change record</Button>
                    </>
                )}
            />

            <nav className="mb-5 flex gap-1 overflow-x-auto border-b border-line" aria-label="Sections">
                {tabs.map(([k, l]) => (
                    <button key={k} onClick={() => setTab(k)} className={clsx('-mb-px border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap', tab === k ? 'border-gold-400 text-forest-950' : 'border-transparent text-muted hover:text-forest-800')}>{l}</button>
                ))}
            </nav>

            {tab === 'overview' && (
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <Panel>
                        <div className="flex flex-wrap gap-5">
                            <Avatar src={student.photo_url} initials={student.full_name.slice(0, 1)} size="xl" />
                            <div className="min-w-0 flex-1">
                                <Details items={[
                                    ['Status', <Badge status={student.status}>{sentence(student.status)}</Badge>], ['Department', student.department],
                                    ['Faculty', student.faculty], ['Entry', `${student.entry_session} (${student.entry_mode}, ${student.entry_level} level)`],
                                    ['Residency', sentence(student.residency)], ['State and LGA', student.origin],
                                    ['Sex', sentence(student.gender || '')], ['Date of birth', student.date_of_birth],
                                    ['Email', student.email], ['Phone', student.phone],
                                ]} />
                            </div>
                        </div>
                    </Panel>
                    <div className="space-y-6">
                        <Panel title="Next of kin and sponsor">
                            <Details columns={1} items={[
                                ['Next of kin', p.nok_name && `${p.nok_name} (${p.nok_relationship}), ${p.nok_phone}`],
                                ['Sponsor', p.sponsor_name && `${p.sponsor_name}${p.sponsor_phone ? `, ${p.sponsor_phone}` : ''}`],
                                ['Contact address', p.contact_address],
                            ]} />
                        </Panel>
                        <Panel title="Schools attended" padded={schools.length === 0}>
                            {schools.length === 0 ? <p className="text-sm text-muted">None recorded.</p> : (
                                <ul className="divide-y divide-line text-sm">{schools.map((s, i) => <li key={i} className="px-5 py-2.5"><span className="font-medium">{s.name}</span><span className="block text-xs text-muted">{[s.qualification, [s.from_year, s.to_year].filter(Boolean).join('–')].filter(Boolean).join(', ')}</span></li>)}</ul>
                            )}
                        </Panel>
                        <Panel title="Sessions" padded={false}>
                            <ul className="divide-y divide-line text-sm">
                                {registrations.map((r) => <li key={r.session} className="flex items-center justify-between px-5 py-2.5"><span>{r.session}, {r.level} level</span><Badge status={r.status}>{sentence(r.status)}</Badge></li>)}
                                {registrations.length === 0 && <li className="px-5 py-3 text-muted">Not registered for any session.</li>}
                            </ul>
                        </Panel>
                        {can.delete && <Button variant="danger-ghost" icon={Trash2} onClick={() => setDialog('delete')}>Delete this record</Button>}
                    </div>
                </div>
            )}

            {tab === 'courses' && (
                <div className="space-y-6">
                    {can.edit && <div className="flex justify-end"><Button variant="secondary" icon={RotateCcw} onClick={() => setDialog('reset')}>Reset course registration</Button></div>}
                    {courseRegistrations.length === 0 && <Panel><p className="text-sm text-muted">No course registrations.</p></Panel>}
                    {courseRegistrations.map((sess) => (
                        <Panel key={sess.session} title={`${sess.session} session`}>
                            <div className="grid gap-6 lg:grid-cols-2">
                                {sess.semesters.map((sem) => (
                                    <div key={sem.semester}>
                                        <p className="mb-1 text-sm font-semibold text-forest-900">{semesterName(sem.semester)}, {sem.units} units</p>
                                        <Table>
                                            <tbody>{sem.courses.map((c) => (
                                                <tr key={c.code}><td className="w-24 font-semibold">{c.code}</td><td>{c.title}{c.carryover && <Badge tone="red" className="ml-2">CO</Badge>}</td><td className="num w-10">{c.units}</td><td className="num w-10 font-semibold">{c.grade || ''}</td></tr>
                                            ))}</tbody>
                                        </Table>
                                    </div>
                                ))}
                            </div>
                        </Panel>
                    ))}
                    {registrationLog.length > 0 && (
                        <Panel title="Registration changes" padded={false}>
                            <ul className="divide-y divide-line text-sm">
                                {registrationLog.map((l, i) => <li key={i} className="flex justify-between px-5 py-2"><span><span className="font-semibold">{l.code}</span> {l.action}{l.window ? ` (${sentence(l.window)})` : ''}</span><span className="text-xs text-muted">{l.at}</span></li>)}
                            </ul>
                        </Panel>
                    )}
                </div>
            )}

            {tab === 'payments' && (
                <Panel padded={invoices.length === 0} actions={can.payments && <Button size="sm" variant="secondary" href={`/staff/payments?search=${encodeURIComponent(student.matric_no)}`}>Open in Payments</Button>} title="Payment history">
                    {invoices.length === 0 ? <p className="text-sm text-muted">No invoices.</p> : (
                        <div className="px-5">
                            <Table>
                                <thead><tr><th>Reference</th><th>For</th><th className="num">Billed</th><th className="num">Paid</th><th>Status</th><th>Payments</th></tr></thead>
                                <tbody>
                                    {invoices.map((i) => (
                                        <tr key={i.id}>
                                            <td className="font-mono text-xs">{i.reference}</td>
                                            <td className="text-sm">{i.purpose}, {i.session}</td>
                                            <td className="num">{money(i.amount)}</td>
                                            <td className="num">{money(i.amount_paid)}</td>
                                            <td><Badge status={i.status}>{sentence(i.status)}</Badge></td>
                                            <td className="text-xs text-muted">{i.payments.map((p, k) => <div key={k}>{p.date}: {money(p.amount)} {p.kind === 'waiver' ? 'waiver' : p.channel}{p.reference ? ` (${p.reference})` : ''}{p.by ? `, by ${p.by}` : ''}</div>)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        </div>
                    )}
                </Panel>
            )}

            {tab === 'results' && (
                <Panel title="Results">
                    {semesters.length === 0 ? <p className="text-sm text-muted">No published results.</p> : (
                        <div className="space-y-8">
                            {[...semesters].reverse().map((s) => (
                                <div key={`${s.session}${s.semester}`}>
                                    <h3 className="mb-2 font-semibold text-forest-900">{s.session}, {semesterName(s.semester).toLowerCase()}</h3>
                                    <SemesterTable s={s} />
                                    <SemesterSummary summary={s.summary} />
                                </div>
                            ))}
                        </div>
                    )}
                </Panel>
            )}

            {tab === 'status' && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <Panel title="Access granted" actions={can.access && <Button size="sm" icon={Unlock} onClick={() => setDialog('access')}>Grant access</Button>} padded={overrides.length === 0}>
                        {overrides.length === 0 ? <p className="text-sm text-muted">No special access. Fees and registration follow the session's normal windows.</p> : (
                            <ul className="divide-y divide-line text-sm">
                                {overrides.map((o) => (
                                    <li key={o.id} className="flex items-start justify-between gap-3 px-5 py-3">
                                        <span><span className="font-medium">{o.type}</span>, {o.session}<span className="block text-xs text-muted">{o.expires_at ? `Until ${o.expires_at}` : 'No end date'}. {o.note}{o.by ? ` (${o.by})` : ''}</span></span>
                                        {o.active ? (can.access && <Button size="sm" variant="danger-ghost" onClick={() => confirm('Remove this access?') && router.delete(`/staff/student-access/${o.id}`, { preserveScroll: true })}>Remove</Button>) : <Badge tone="grey">Expired</Badge>}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                    <div className="space-y-6">
                        <Panel title="Deferments" padded={deferments.length === 0}>
                            {deferments.length === 0 ? <p className="text-sm text-muted">None.</p> : (
                                <ul className="divide-y divide-line text-sm">{deferments.map((d, i) => <li key={i} className="px-5 py-3"><div className="flex justify-between"><span>{d.session}, {d.sessions} session(s)</span><Badge status={d.status}>{sentence(d.status)}</Badge></div><p className="text-xs text-muted">{d.reason}</p></li>)}</ul>
                            )}
                        </Panel>
                        <Panel title="Disciplinary record" padded={discipline.length === 0}>
                            {discipline.length === 0 ? <p className="text-sm text-muted">None.</p> : (
                                <ul className="divide-y divide-line text-sm">{discipline.map((d, i) => <li key={i} className="px-5 py-3"><div className="flex justify-between"><span className="font-medium">{d.action}: {d.offence}</span><Badge status={d.status === 'active' ? 'suspended' : 'lifted'}>{sentence(d.status)}</Badge></div><p className="text-xs text-muted">{d.starts_on}{d.ends_on ? ` to ${d.ends_on}` : ''}</p></li>)}</ul>
                            )}
                        </Panel>
                    </div>
                </div>
            )}

            <Dialog size="lg" open={editing} onClose={() => setEditing(false)} title="Change student record" footer={<><Button variant="secondary" onClick={() => setEditing(false)}>Cancel</Button><Button loading={form.processing} onClick={() => form.put(`/staff/students/${student.id}`, { preserveScroll: true, onSuccess: () => setEditing(false) })}>Save change</Button></>}>
                <p className="mb-3 text-xs font-medium text-muted">Identity</p>
                <div className="grid gap-4 sm:grid-cols-3">
                    <Input className="sm:col-span-3" label="Matric number" value={form.data.matric_no} onChange={set('matric_no')} error={form.errors.matric_no} hint="The student signs in with this. Tell them if you change it." required />
                    <Input label="Surname" value={form.data.surname} onChange={set('surname')} error={form.errors.surname} required />
                    <Input label="First name" value={form.data.first_name} onChange={set('first_name')} error={form.errors.first_name} required />
                    <Input label="Other names" value={form.data.other_names} onChange={set('other_names')} error={form.errors.other_names} />
                    <Select label="Sex" value={form.data.gender} onChange={set('gender')} options={[{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }]} />
                    <Input label="Date of birth" type="date" value={form.data.date_of_birth} onChange={set('date_of_birth')} error={form.errors.date_of_birth} />
                    <Input label="Phone" value={form.data.phone} onChange={set('phone')} error={form.errors.phone} />
                    <Input className="sm:col-span-3" label="Email" type="email" value={form.data.email} onChange={set('email')} error={form.errors.email} />
                </div>
                <p className="mt-6 mb-3 text-xs font-medium text-muted">Academic record</p>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Select label="Status" value={form.data.status} onChange={set('status')} placeholder={false} options={['active', 'deferred', 'suspended', 'withdrawn', 'graduated'].map((s) => ({ value: s, label: sentence(s) }))} />
                    <Select label="Level" value={form.data.current_level} onChange={set('current_level')} error={form.errors.current_level} placeholder={false} options={(programmes.find((p) => String(p.id) === String(form.data.programme_id))?.levels ?? []).map((l) => ({ value: l, label: `${l} level` }))} hint="Levels of the programme chosen below." />
                    <Select className="sm:col-span-2" label="Programme" value={form.data.programme_id} onChange={(e) => {
                        const levels = programmes.find((p) => String(p.id) === e.target.value)?.levels ?? [];
                        form.setData({ ...form.data, programme_id: e.target.value, current_level: levels.includes(Number(form.data.current_level)) ? form.data.current_level : (levels[0] ?? '') });
                    }} placeholder={false} options={programmes.map((p) => ({ value: p.id, label: `${p.award} ${p.name}` }))} hint="Use for an approved change of course." />
                    <Select label="Residency" value={form.data.residency} onChange={set('residency')} placeholder={false} options={[{ value: 'indigene', label: 'Kaduna indigene' }, { value: 'non_indigene', label: 'Non-indigene' }, { value: 'foreign', label: 'Foreign' }]} />
                    <Input className="sm:col-span-2" label="Reason for the change" value={form.data.reason} onChange={set('reason')} error={form.errors.reason} hint="Recorded in the audit log, e.g. the student's request letter or a Senate approval reference." required />
                </div>
            </Dialog>
            {dialog === 'reset' && <ResetDialog student={student} sessions={sessions} currentSession={currentSession} onClose={() => setDialog(null)} />}
            {dialog === 'access' && <AccessDialog student={student} sessions={sessions} currentSession={currentSession} onClose={() => setDialog(null)} />}
            {dialog === 'delete' && <DeleteDialog student={student} onClose={() => setDialog(null)} />}
        </PortalLayout>
    );
}
