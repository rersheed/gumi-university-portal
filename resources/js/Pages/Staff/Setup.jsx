import { router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Checkbox, Dialog, EmptyState, Input, PageHeader, Pagination, Panel, SearchBox, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { semesterName } from '@/lib/format';

const levelOptions = (all) => all.map((l) => ({ value: l, label: `${l} level` }));

/** Columns shown and fields edited for each reference table. */
const schema = (options) => ({
    faculties: {
        columns: [['Name', (r) => r.name], ['Code', (r) => r.code]],
        fields: [{ name: 'name', label: 'Name', span: 2 }, { name: 'code', label: 'Code' }],
    },
    departments: {
        columns: [['Name', (r) => r.name], ['Code', (r) => r.code], ['Faculty', (r) => r.faculty?.name]],
        fields: [{ name: 'faculty_id', label: 'Faculty', type: 'select', options: options.faculties, span: 2 }, { name: 'name', label: 'Name', span: 2 }, { name: 'code', label: 'Code' }, { name: 'public_email', label: 'Public email (shown on programme pages)', type: 'email', span: 2 }],
    },
    programmes: {
        columns: [
            ['Programme', (r) => `${r.award} ${r.name}`], ['Code', (r) => r.code], ['Department', (r) => r.department?.name],
            ['Type', (r) => `${r.level_type}, ${r.duration_years} yrs${r.study_mode && r.study_mode !== 'regular' ? `, ${r.study_mode === 'part_time' ? 'part-time' : 'professional'}` : ''}`],
            ['Levels', (r) => (r.levels?.length ? r.levels.join(', ') : '—')], ['Units per semester', (r) => `${r.min_units}–${r.max_units}`],
            ['', (r) => !r.is_active && <Badge tone="grey">Inactive</Badge>],
        ],
        fields: [
            { name: 'department_id', label: 'Department', type: 'select', options: options.departments, span: 2 },
            { name: 'name', label: 'Name', span: 2 }, { name: 'award', label: 'Award', placeholder: 'B.Sc.' }, { name: 'code', label: 'Code' },
            { name: 'level_type', label: 'Level', type: 'select', options: [{ value: 'UG', label: 'Undergraduate' }, { value: 'PG', label: 'Postgraduate' }] },
            { name: 'study_mode', label: 'Tuition is paid through', type: 'select', options: [{ value: 'regular', label: 'PayPro' }, { value: 'part_time', label: 'Paystack — part-time' }, { value: 'professional', label: 'Paystack — professional' }] },
            { name: 'duration_years', label: 'Duration (years)', type: 'number' },
            { name: 'levels', label: 'Levels in this programme', type: 'levels', span: 2, hint: 'Students start at the first level ticked (Direct Entry at the second) and finish at the last.' },
            { name: 'min_units', label: 'Minimum units per semester', type: 'number' }, { name: 'max_units', label: 'Maximum units per semester', type: 'number' },
            { name: 'is_active', label: 'Open for admission and registration', type: 'checkbox', span: 2 },
        ],
        defaults: { level_type: 'UG', study_mode: 'regular', duration_years: 4, levels: [100, 200, 300, 400], min_units: 15, max_units: 24, is_active: true },
    },
    sessions: {
        columns: [
            ['Session', (r) => <span className="font-semibold">{r.name}</span>], ['', (r) => r.is_current && <Badge tone="gold">Current</Badge>],
            ['Semester', (r) => semesterName(r.current_semester)],
            ['Course registration', (r) => <Badge status={r.registration_open ? 'active' : 'draft'}>{r.registration_open ? (r.registration_closes_on ? `Open to ${r.registration_closes_on}` : 'Open') : 'Closed'}</Badge>],
            ['Add/drop', (r) => <Badge status={r.add_drop_open ? 'active' : 'draft'}>{r.add_drop_open ? (r.add_drop_closes_on ? `Open to ${r.add_drop_closes_on}` : 'Open') : 'Closed'}</Badge>],
            ['Exam cards', (r) => <Badge status={r.exam_card_open ? 'active' : 'draft'}>{r.exam_card_open ? 'Printable' : 'Closed'}</Badge>],
            ['Application forms', (r) => {
                const open = (r.windows || []).filter((w) => w.is_open).map((w) => w.school?.name).filter(Boolean);
                return open.length ? open.join(', ') : 'All closed';
            }],
        ],
        fields: [
            { name: 'name', label: 'Session', placeholder: '2026/2027', span: 2 },
            { name: 'starts_on', label: 'Starts', type: 'date' }, { name: 'ends_on', label: 'Ends', type: 'date' },
            { name: 'current_semester', label: 'Current semester', type: 'select', options: [{ value: 1, label: 'First' }, { value: 2, label: 'Second' }] },
            { name: 'registration_open', label: 'Course registration open', type: 'checkbox' },
            { name: 'registration_closes_on', label: 'Registration closes on (optional)', type: 'date' },
            { name: 'add_drop_open', label: 'Add and drop open', type: 'checkbox' },
            { name: 'add_drop_closes_on', label: 'Add/drop closes on (optional)', type: 'date' },
            { name: 'exam_card_open', label: 'Students can print exam cards', type: 'checkbox' },
        ],
        defaults: { current_semester: 1, registration_open: false, add_drop_open: false, exam_card_open: true, admission_open: false },
    },
    courses: {
        columns: [['Code', (r) => <span className="font-semibold">{r.code}</span>], ['Title', (r) => r.title], ['Units', (r) => r.units], ['Level', (r) => r.level], ['Semester', (r) => r.semester], ['Department', (r) => r.department?.name]],
        fields: [
            { name: 'department_id', label: 'Department', type: 'select', options: options.departments, span: 2 },
            { name: 'code', label: 'Code', placeholder: 'CSC 101' }, { name: 'units', label: 'Units', type: 'number' },
            { name: 'title', label: 'Title', span: 2 },
            { name: 'level', label: 'Level', type: 'select', options: levelOptions(options.levels ?? []) }, { name: 'semester', label: 'Semester', type: 'select', options: [{ value: 1, label: 'First' }, { value: 2, label: 'Second' }] },
        ],
        defaults: { units: 3, level: 100, semester: 1 },
    },
});

function Editor({ resource, def, row, schools = [], onClose }) {
    const allLevels = usePage().props.levels ?? [100, 200, 300, 400, 500, 600, 700, 800, 900];
    const initial = Object.fromEntries(def.fields.map((f) => [f.name, row?.[f.name] ?? def.defaults?.[f.name] ?? (f.type === 'checkbox' ? false : '')]));
    if (resource === 'sessions') {
        initial.schools = Object.fromEntries(schools.map((s) => {
            const window = row?.windows?.find((w) => w.school?.code === s.code);
            return [s.code, window ? !!window.is_open : s.code === 'UG' && !!row?.admission_open];
        }));
    }
    if (initial.starts_on) initial.starts_on = String(initial.starts_on).slice(0, 10);
    if (initial.ends_on) initial.ends_on = String(initial.ends_on).slice(0, 10);
    ['registration_closes_on', 'add_drop_closes_on'].forEach((k) => { if (initial[k]) initial[k] = String(initial[k]).slice(0, 10); });
    const form = useForm(initial);

    const save = () => {
        const opts = { preserveScroll: true, onSuccess: onClose };
        row ? form.put(`/staff/setup/${resource}/${row.id}`, opts) : form.post(`/staff/setup/${resource}`, opts);
    };

    return (
        <Dialog open onClose={onClose} title={row ? 'Edit' : 'Add new'} size="lg" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={save} loading={form.processing}>Save</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                {def.fields.map((f) => {
                    const common = { className: f.span === 2 ? 'sm:col-span-2' : '', label: f.label, error: form.errors[f.name] };
                    if (f.type === 'select') return <Select key={f.name} {...common} value={form.data[f.name]} onChange={(e) => form.setData(f.name, e.target.value)} options={f.options.map((o) => ({ value: o.value ?? o.id, label: o.label ?? o.name }))} />;
                    if (f.type === 'checkbox') return <Checkbox key={f.name} className={common.className} label={f.label} checked={!!form.data[f.name]} onChange={(e) => form.setData(f.name, e.target.checked)} />;
                    if (f.type === 'levels') {
                        const chosen = (form.data[f.name] || []).map(Number);
                        const toggle = (l) => form.setData(f.name, chosen.includes(l) ? chosen.filter((x) => x !== l) : [...chosen, l].sort((a, b) => a - b));
                        return (
                            <fieldset key={f.name} className={common.className}>
                                <legend className="mb-1.5 text-sm font-medium">{f.label}</legend>
                                <div className="flex flex-wrap gap-2">
                                    {allLevels.map((l) => (
                                        <label key={l} className={`cursor-pointer rounded-md border px-3 py-1.5 text-sm font-semibold ${chosen.includes(l) ? 'border-forest-700 bg-forest-50 text-forest-900' : 'border-line text-muted hover:border-forest-600'}`}>
                                            <input type="checkbox" className="sr-only" checked={chosen.includes(l)} onChange={() => toggle(l)} />{l}
                                        </label>
                                    ))}
                                </div>
                                {f.hint && <p className="mt-1 text-xs text-muted">{f.hint}</p>}
                                {(form.errors[f.name] || form.errors[`${f.name}.0`]) && <p className="mt-1 text-xs font-medium text-torch-600">{form.errors[f.name] || form.errors[`${f.name}.0`]}</p>}
                            </fieldset>
                        );
                    }
                    return <Input key={f.name} {...common} type={f.type || 'text'} placeholder={f.placeholder} value={form.data[f.name] ?? ''} onChange={(e) => form.setData(f.name, e.target.value)} />;
                })}
                {resource === 'sessions' && schools.map((s) => (
                    <Checkbox key={s.code} className="sm:col-span-2" label={`${s.name} applications open`} checked={!!form.data.schools?.[s.code]} onChange={(e) => form.setData('schools', { ...form.data.schools, [s.code]: e.target.checked })} />
                ))}
            </div>
        </Dialog>
    );
}

export default function Setup({ resource, title, rows, search, options }) {
    const def = schema(options)[resource];
    const [editing, setEditing] = useState(null);

    return (
        <PortalLayout title={title}>
            <PageHeader title={title} actions={<Button icon={Plus} onClick={() => setEditing('new')}>Add</Button>} />
            <Panel padded={false}>
                <div className="border-b border-line px-5 py-3"><SearchBox value={search} /></div>
                {rows.data.length === 0 ? <div className="p-5"><EmptyState title="Nothing here yet" action={<Button icon={Plus} onClick={() => setEditing('new')}>Add the first one</Button>} /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr>{def.columns.map(([h], i) => <th key={i}>{h}</th>)}<th className="w-28" /></tr></thead>
                            <tbody>
                                {rows.data.map((r) => (
                                    <tr key={r.id}>
                                        {def.columns.map(([, fn], i) => <td key={i}>{fn(r)}</td>)}
                                        <td className="text-right whitespace-nowrap">
                                            {resource === 'sessions' && !r.is_current && (
                                                <Button size="sm" variant="ghost" onClick={() => confirm(`Make ${r.name} the current session for every portal?`) && router.post(`/staff/sessions/${r.id}/current`, {}, { preserveScroll: true })}>Make current</Button>
                                            )}
                                            <button className="rounded p-1.5 text-muted hover:bg-paper hover:text-forest-800" onClick={() => setEditing(r)} aria-label="Edit"><Pencil className="size-4" /></button>
                                            <button className="rounded p-1.5 text-muted hover:bg-torch-50 hover:text-torch-600" onClick={() => confirm('Delete this record?') && router.delete(`/staff/setup/${resource}/${r.id}`, { preserveScroll: true })} aria-label="Delete"><Trash2 className="size-4" /></button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={rows} /></div>
            </Panel>
            {editing && <Editor resource={resource} def={def} schools={options.schools || []} row={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />}
        </PortalLayout>
    );
}
