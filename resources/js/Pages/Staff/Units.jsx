import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Checkbox, Dialog, Input, PageHeader, Panel, Select } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

const blank = { name: '', code: '', kind: 'school', parent_id: '', audience: '', summary: '', entry_modes: [] };

function UnitForm({ unit, kinds, modes, colleges, onClose }) {
    const form = useForm(unit ? {
        name: unit.name, code: unit.code, kind: unit.kind, parent_id: unit.parent_id || '',
        audience: unit.audience || '', summary: unit.summary || '', entry_modes: unit.entry_modes || [],
    } : blank);
    const kindOptions = Object.entries(kinds).map(([value, label]) => ({ value, label }));
    const save = () => unit
        ? form.put(`/staff/units/${unit.slug}`, { preserveScroll: true, onSuccess: onClose })
        : form.post('/staff/units', { preserveScroll: true, onSuccess: onClose });

    return (
        <Dialog open onClose={onClose} size="lg" title={unit ? unit.name : 'Add a unit'} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={save} loading={form.processing}>Save</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Input className="sm:col-span-2" label="Name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
                <Input label="Code" value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} error={form.errors.code} />
                <Select label="Kind" value={form.data.kind} onChange={(e) => form.setData('kind', e.target.value)} options={kindOptions} placeholder={false} />
                {form.data.kind !== 'college' && form.data.kind !== 'directorate' && (
                    <Select className="sm:col-span-2" label="Under which college?" value={form.data.parent_id} onChange={(e) => form.setData('parent_id', e.target.value)} options={[{ value: '', label: 'None — it stands on its own' }, ...colleges.map((c) => ({ value: c.id, label: c.name }))]} placeholder={false} />
                )}
                {form.data.kind !== 'directorate' && (
                    <>
                        <Input className="sm:col-span-2" label="Who is it for?" value={form.data.audience} onChange={(e) => form.setData('audience', e.target.value)} />
                        <Input className="sm:col-span-2" label="Short description" value={form.data.summary} onChange={(e) => form.setData('summary', e.target.value)} />
                        <div className="sm:col-span-2">
                            <p className="mb-2 text-sm font-medium">Ways to apply</p>
                            <div className="grid gap-2 sm:grid-cols-2">
                                {modes.map((mode) => (
                                    <Checkbox
                                        key={mode.value}
                                        label={mode.label}
                                        checked={form.data.entry_modes.includes(mode.value)}
                                        onChange={(e) => form.setData('entry_modes', e.target.checked ? [...form.data.entry_modes, mode.value] : form.data.entry_modes.filter((m) => m !== mode.value))}
                                    />
                                ))}
                            </div>
                        </div>
                    </>
                )}
            </div>
        </Dialog>
    );
}

function AssignForm({ unit, staff, onClose }) {
    const form = useForm({
        director: unit.officers.director.map((p) => p.id),
        ict: unit.officers.ict.map((p) => p.id),
        bursary: unit.officers.bursary.map((p) => p.id),
    });
    const [query, setQuery] = useState('');
    const people = staff.filter((p) => p.label.toLowerCase().includes(query.toLowerCase()));
    const toggle = (duty, id) => form.setData(duty, form.data[duty].includes(id) ? form.data[duty].filter((n) => n !== id) : [...form.data[duty], id]);

    return (
        <Dialog open onClose={onClose} size="lg" title={`Officers for ${unit.name}`} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={() => form.put(`/staff/units/${unit.slug}/assign`, { preserveScroll: true, onSuccess: onClose })} loading={form.processing}>Save officers</Button></>}>
            <p className="mb-3 text-sm text-muted">The director and ICT assistants open this unit’s application form. Bursary staff see and record its payments. A college’s officers also cover the schools and institutions under it.</p>
            <Input label="Find a staff member" value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Staff number or name" />
            <div className="mt-4 max-h-80 space-y-3 overflow-y-auto">
                {people.map((person) => (
                    <div key={person.id} className="rounded-md border border-line px-3 py-2">
                        <p className="text-sm font-semibold text-forest-950">{person.label}</p>
                        <div className="mt-1 flex flex-wrap gap-4">
                            {[['director', 'Director'], ['ict', 'ICT assistant'], ['bursary', 'Bursary']].map(([duty, label]) => (
                                <Checkbox key={duty} label={label} checked={form.data[duty].includes(person.id)} onChange={() => toggle(duty, person.id)} />
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </Dialog>
    );
}

function UnitBlock({ unit, nested, onEdit, onAssign }) {
    return (
        <div className={nested ? 'border-t border-line bg-paper/50 px-5 py-4 sm:pl-10' : 'px-5 py-4'}>
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <Badge tone="grey">{unit.kind_label}</Badge>
                    <p className="mt-1 font-semibold text-forest-950">{unit.name}</p>
                    <p className="text-sm text-muted">{unit.accepts_applications ? 'Takes applications' : 'Directorate — no application form'}</p>
                    <p className="mt-2 text-sm text-ink/80">
                        Director: {unit.officers.director.map((p) => p.label).join(', ') || 'Not assigned'}
                        <br />ICT: {unit.officers.ict.map((p) => p.label).join(', ') || 'Not assigned'}
                        <br />Bursary: {unit.officers.bursary.map((p) => p.label).join(', ') || 'Not assigned'}
                    </p>
                </div>
                <div className="flex gap-2">
                    <Button size="sm" variant="secondary" onClick={() => onAssign(unit)}>Assign officers</Button>
                    <Button size="sm" variant="ghost" onClick={() => onEdit(unit)}>Edit</Button>
                </div>
            </div>
            {unit.children?.map((child) => <UnitBlock key={child.slug} unit={child} nested onEdit={onEdit} onAssign={onAssign} />)}
        </div>
    );
}

export default function Units({ units, staff, kinds, modes, colleges }) {
    const [editing, setEditing] = useState(null);
    const [assigning, setAssigning] = useState(null);

    return (
        <PortalLayout title="Colleges and directorates">
            <PageHeader
                title="Colleges and directorates"
                description="A college can have a school or an institution under it. Assign a director and ICT assistants to open its forms, and bursary staff to manage its payments."
                actions={<Button onClick={() => setEditing('new')}>Add</Button>}
            />
            <Panel padded={false}>
                {units.map((unit) => <UnitBlock key={unit.slug} unit={unit} onEdit={setEditing} onAssign={setAssigning} />)}
            </Panel>
            {editing && <UnitForm unit={editing === 'new' ? null : editing} kinds={kinds} modes={modes} colleges={colleges} onClose={() => setEditing(null)} />}
            {assigning && <AssignForm unit={assigning} staff={staff} onClose={() => setAssigning(null)} />}
        </PortalLayout>
    );
}
