import { Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowUpDown, Download, Plus, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { Alert, Badge, Button, Dialog, EmptyState, Input, PageHeader, Pagination, Panel, SearchBox, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { publicKey, sentence } from '@/lib/format';

function AddStudent({ programmes, sessions, states, onClose }) {
    const form = useForm({
        matric_no: '', surname: '', first_name: '', other_names: '', gender: '', date_of_birth: '', email: '', phone: '',
        programme_id: '', entry_session_id: sessions[0]?.id || '', entry_level: '', current_level: '', entry_mode: 'UTME', residency: 'indigene', state_id: '',
    });
    const set = (k) => (e) => form.setData(k, e.target.value);
    // Levels come from the chosen programme (Setup > Programmes).
    const programme = programmes.find((p) => String(p.id) === String(form.data.programme_id));
    const levels = (programme?.levels ?? []).map((l) => ({ value: l, label: `${l} level` }));
    const chooseProgramme = (e) => {
        const next = programmes.find((p) => String(p.id) === e.target.value);
        form.setData({ ...form.data, programme_id: e.target.value, entry_level: next?.levels?.[0] ?? '', current_level: next?.levels?.[0] ?? '' });
    };
    return (
        <Dialog open size="lg" onClose={onClose} title="Add a student" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post('/staff/students')}>Add student</Button></>}>
            <div className="grid gap-4 sm:grid-cols-3">
                <Input className="sm:col-span-3" label="Matric number" value={form.data.matric_no} onChange={set('matric_no')} error={form.errors.matric_no} hint="Leave blank to generate the next number for the programme and entry year." />
                <Input label="Surname" value={form.data.surname} onChange={set('surname')} error={form.errors.surname} required />
                <Input label="First name" value={form.data.first_name} onChange={set('first_name')} error={form.errors.first_name} required />
                <Input label="Other names" value={form.data.other_names} onChange={set('other_names')} />
                <Select label="Sex" value={form.data.gender} onChange={set('gender')} options={[{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }]} />
                <Input label="Date of birth" type="date" value={form.data.date_of_birth} onChange={set('date_of_birth')} error={form.errors.date_of_birth} />
                <Input label="Phone" value={form.data.phone} onChange={set('phone')} error={form.errors.phone} />
                <Input className="sm:col-span-2" label="Email" type="email" value={form.data.email} onChange={set('email')} error={form.errors.email} />
                <Select label="State of origin" value={form.data.state_id} onChange={set('state_id')} options={states.map((s) => ({ value: s.id, label: s.name }))} />
                <Select className="sm:col-span-3" label="Programme" value={form.data.programme_id} error={form.errors.programme_id} options={programmes.map((p) => ({ value: p.id, label: `${p.award} ${p.name}` }))} required onChange={chooseProgramme} />
                <Select label="Entry session" value={form.data.entry_session_id} onChange={set('entry_session_id')} placeholder={false} options={sessions.map((s) => ({ value: s.id, label: s.name }))} />
                <Select label="Entry level" value={form.data.entry_level} onChange={set('entry_level')} error={form.errors.entry_level} placeholder={programme ? false : 'Choose a programme first'} options={levels} />
                <Select label="Current level" value={form.data.current_level} onChange={set('current_level')} error={form.errors.current_level} placeholder={programme ? false : 'Choose a programme first'} options={levels} />
                <Select label="Mode of entry" value={form.data.entry_mode} onChange={set('entry_mode')} placeholder={false} options={['UTME', 'DE', 'PG', 'TRANSFER'].map((m) => ({ value: m, label: m }))} />
                <Select label="Residency" value={form.data.residency} onChange={set('residency')} placeholder={false} options={[{ value: 'indigene', label: 'Kaduna indigene' }, { value: 'non_indigene', label: 'Non-indigene' }, { value: 'foreign', label: 'Foreign' }]} />
            </div>
        </Dialog>
    );
}

function UploadStudents({ onClose }) {
    const input = useRef();
    const [busy, setBusy] = useState(false);
    return (
        <Dialog open onClose={onClose} title="Upload students from a spreadsheet" footer={<Button variant="secondary" onClick={onClose}>Close</Button>}>
            <ol className="list-decimal space-y-2 pl-5 text-sm">
                <li>Download the template and fill one student per row. Save it as CSV.</li>
                <li><strong>programme_code</strong> must match a programme code (e.g. CSC) and <strong>entry_session</strong> a session (e.g. 2025/2026). Leave matric_no blank to generate one.</li>
                <li>Upload. Rows with problems are skipped and listed; fix them and upload just those rows again.</li>
            </ol>
            <div className="mt-5 flex flex-wrap gap-2">
                <Button variant="secondary" icon={Download} href="/staff/students/upload/template" as="a">Template</Button>
                <input ref={input} type="file" accept=".csv,text/csv" className="sr-only" onChange={(e) => {
                    const f = e.target.files?.[0]; if (!f) return;
                    router.post('/staff/students/upload', { file: f }, { forceFormData: true, onStart: () => setBusy(true), onFinish: () => setBusy(false), onSuccess: onClose });
                    e.target.value = '';
                }} />
                <Button icon={Upload} loading={busy} onClick={() => input.current.click()}>Choose CSV and upload</Button>
            </div>
        </Dialog>
    );
}

function ImportResult({ result }) {
    if (!result) return null;
    const download = () => {
        const rows = [['matric_no', 'name', 'temporary_password'], ...result.created.map((c) => [c.matric_no, c.name, c.password])];
        const csv = rows.map((r) => r.map((v) => `"${String(v).replaceAll('"', '""')}"`).join(',')).join('\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
        a.download = 'new-student-logins.csv';
        a.click();
    };
    return (
        <Panel className="mb-6" title="Upload result" actions={result.created.length > 0 && <Button size="sm" icon={Download} onClick={download}>Download login slips (CSV)</Button>}>
            <p className="text-sm">{result.created.length} students added. Download their temporary passwords now: they are not shown again.</p>
            {result.errors.length > 0 && (
                <Alert tone="red" className="mt-4" title={`${result.errors.length} rows skipped`}>
                    <ul className="mt-1 max-h-48 list-disc overflow-y-auto pl-5">{result.errors.map((e) => <li key={e}>{e}</li>)}</ul>
                </Alert>
            )}
        </Panel>
    );
}

/** Move every active student of a programme from one of its levels to another, e.g. Computer Science 100 -> 200 after year one. */
function MoveLevel({ programmes, counts, onClose }) {
    const form = useForm({ programme_id: programmes[0]?.id || '', from_level: '', to_level: '', reason: '' });
    const programme = programmes.find((p) => String(p.id) === String(form.data.programme_id));
    const levels = programme?.levels ?? [];
    const count = Number(counts?.[form.data.programme_id]?.[form.data.from_level] ?? 0);
    const options = levels.map((l) => ({ value: l, label: `${l} level (${counts?.[form.data.programme_id]?.[l] ?? 0} active)` }));
    const save = () => confirm(`Move ${count} student(s) from ${form.data.from_level} to ${form.data.to_level} level?`) && form.post('/staff/students-levels', { preserveScroll: true, onSuccess: onClose });

    return (
        <Dialog open onClose={onClose} title="Move students to another level" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} disabled={!count || !form.data.to_level || form.data.from_level === form.data.to_level} onClick={save}>Move {count || ''} student{count === 1 ? '' : 's'}</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Select className="sm:col-span-2" label="Programme" value={form.data.programme_id} onChange={(e) => form.setData({ ...form.data, programme_id: e.target.value, from_level: '', to_level: '' })} error={form.errors.programme_id} placeholder={false} options={programmes.map((p) => ({ value: p.id, label: `${p.award} ${p.name}` }))} />
                <Select label="From level" value={form.data.from_level} onChange={(e) => form.setData('from_level', e.target.value)} error={form.errors.from_level} options={options} />
                <Select label="To level" value={form.data.to_level} onChange={(e) => form.setData('to_level', e.target.value)} error={form.errors.to_level} options={levels.map((l) => ({ value: l, label: `${l} level` }))} />
                <Input className="sm:col-span-2" label="Reason" value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} error={form.errors.reason} hint="Recorded in the audit log, e.g. end of year one, Senate approval reference." required />
            </div>
            <p className="mt-4 text-sm text-muted">Only active students move. Deferred, suspended, withdrawn and graduated students stay where they are.</p>
        </Dialog>
    );
}

export default function Index({ students, filters, programmes, faculties = [], sources = {}, sessions = [], states = [], canCreate, canMoveLevels = false, levelCounts = {} }) {
    const { flash, levels: allLevels = [] } = usePage().props;
    const [dialog, setDialog] = useState(null);
    const go = (patch) => router.get('/staff/students', { ...filters, ...patch }, { preserveState: true, replace: true });

    return (
        <PortalLayout title="Students">
            <PageHeader
                title="Students"
                description={`${students.total.toLocaleString()} students in your scope.`}
                actions={(
                    <>
                        <Button variant="secondary" icon={Download} as="a" href={`/staff/students-export?${new URLSearchParams(Object.entries(filters).filter(([, v]) => v)).toString()}`}>Download list (CSV)</Button>
                        {canMoveLevels && <Button variant="secondary" icon={ArrowUpDown} onClick={() => setDialog('levels')}>Move students to another level</Button>}
                        {canCreate && <Button variant="secondary" icon={Upload} onClick={() => setDialog('upload')}>Upload students</Button>}
                        {canCreate && <Button icon={Plus} onClick={() => setDialog('add')}>Add student</Button>}
                    </>
                )}
            />
            <ImportResult result={flash.import} />
            {dialog === 'add' && <AddStudent programmes={programmes} sessions={sessions} states={states} onClose={() => setDialog(null)} />}
            {dialog === 'upload' && <UploadStudents onClose={() => setDialog(null)} />}
            {dialog === 'levels' && <MoveLevel programmes={programmes} counts={levelCounts} onClose={() => setDialog(null)} />}
            <Panel padded={false}>
                <div className="flex flex-wrap gap-3 border-b border-line px-5 py-3">
                    <SearchBox value={filters.search} placeholder="Matric number, name or email" extra={{ programme: filters.programme, faculty: filters.faculty, level: filters.level, status: filters.status, source: filters.source, signin: filters.signin }} />
                    <select className="field-input max-w-[14rem]" value={filters.faculty || ''} onChange={(e) => go({ faculty: e.target.value || undefined, programme: undefined })} aria-label="Faculty">
                        <option value="">All faculties</option>
                        {faculties.map((f) => <option key={f.id} value={f.id}>{f.name}</option>)}
                    </select>
                    <select className="field-input max-w-[16rem]" value={filters.programme || ''} onChange={(e) => go({ programme: e.target.value || undefined })} aria-label="Programme">
                        <option value="">All programmes</option>
                        {programmes.map((p) => <option key={p.id} value={p.code}>{p.award} {p.name}</option>)}
                    </select>
                    <select className="field-input max-w-[9rem]" value={filters.level || ''} onChange={(e) => go({ level: e.target.value || undefined })} aria-label="Level">
                        <option value="">All levels</option>
                        {allLevels.map((l) => <option key={l} value={l}>{l} level</option>)}
                    </select>
                    <select className="field-input max-w-[10rem]" value={filters.status || ''} onChange={(e) => go({ status: e.target.value || undefined })} aria-label="Status">
                        <option value="">Any status</option>
                        {['active', 'deferred', 'suspended', 'withdrawn', 'graduated'].map((s) => <option key={s} value={s}>{sentence(s)}</option>)}
                    </select>
                    <select className="field-input max-w-[15rem]" value={filters.source || ''} onChange={(e) => go({ source: e.target.value || undefined })} aria-label="Where the record came from">
                        <option value="">Any source</option>
                        {Object.entries(sources).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                    </select>
                    <select className="field-input max-w-[13rem]" value={filters.signin || ''} onChange={(e) => go({ signin: e.target.value || undefined })} aria-label="Sign-in">
                        <option value="">Any sign-in state</option>
                        <option value="none">No password yet</option>
                        <option value="old">Old portal password</option>
                        <option value="set">Password set here</option>
                    </select>
                </div>
                {students.data.length === 0 ? <div className="p-5"><EmptyState title="No students match these filters" /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Matric number</th><th>Name</th><th>Programme</th><th className="num">Level</th><th>Status</th></tr></thead>
                            <tbody>
                                {students.data.map((s) => (
                                    <tr key={s.id}>
                                        <td><Link href={`/staff/students/${publicKey(s.matric_no)}`} className="font-semibold text-forest-900 hover:underline">{s.matric_no}</Link></td>
                                        <td>{s.name}</td>
                                        <td className="text-sm">{s.programme}</td>
                                        <td className="num">{s.level}</td>
                                        <td><Badge status={s.status}>{sentence(s.status)}</Badge></td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={students} /></div>
            </Panel>
        </PortalLayout>
    );
}
