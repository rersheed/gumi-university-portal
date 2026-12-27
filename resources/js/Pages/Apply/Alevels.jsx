import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { Alert, Button, Input, Panel, Select } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import Steps from './Steps';

const blankSitting = () => ({ exam_type: 'GCE A-Level', exam_year: '', exam_number: '', results: [{ subject: '', grade: '' }, { subject: '', grade: '' }, { subject: '', grade: '' }] });

function fromSaved(alevels, required) {
    if (!alevels.length) return required ? [blankSitting()] : [];
    const bySitting = {};
    alevels.forEach((a) => {
        bySitting[a.sitting] ??= { exam_type: a.exam_type, exam_year: a.exam_year, exam_number: a.exam_number, results: [] };
        bySitting[a.sitting].results.push({ subject: a.subject, grade: a.grade });
    });
    return Object.values(bySitting);
}

export default function Alevels({ alevels, exams, grades, required, editable }) {
    const form = useForm({ sittings: fromSaved(alevels, required) });
    const sittings = form.data.sittings;
    const update = (si, patch) => form.setData('sittings', sittings.map((s, i) => (i === si ? { ...s, ...patch } : s)));
    const updateResult = (si, ri, patch) => update(si, { results: sittings[si].results.map((r, j) => (j === ri ? { ...r, ...patch } : r)) });

    const submit = (e) => {
        e.preventDefault();
        form.transform((d) => ({ sittings: d.sittings.map((s) => ({ ...s, results: s.results.filter((r) => r.subject && r.grade) })) }));
        form.put('/apply/alevels');
    };

    return (
        <PortalLayout title="A-level results">
            <Steps current="/apply/alevels" />
            {!editable && <Alert className="mb-5">Your application has been submitted, so results can no longer be changed.</Alert>}
            {form.errors.sittings && <Alert tone="red" className="mb-5">{form.errors.sittings}</Alert>}
            <form onSubmit={submit} noValidate>
                <fieldset disabled={!editable} className="space-y-6">
                    {sittings.length === 0 && (
                        <Panel title="A-level results (optional)">
                            <p className="text-sm text-muted">If you have A-level, IJMB, JUPEB or similar results, add them here. Otherwise continue.</p>
                        </Panel>
                    )}
                    {sittings.map((s, si) => (
                        <Panel
                            key={si}
                            title={`Sitting ${si + 1}`}
                            description={si === 0 ? 'Enter each subject and grade as shown on your result.' : 'A second sitting is allowed.'}
                            actions={editable && (si > 0 || !required) && <Button type="button" variant="danger-ghost" size="sm" icon={Trash2} onClick={() => form.setData('sittings', sittings.filter((_, i) => i !== si))}>Remove sitting</Button>}
                        >
                            <div className="grid gap-4 sm:grid-cols-3">
                                <Select label="Examination" value={s.exam_type} onChange={(e) => update(si, { exam_type: e.target.value })} options={exams.map((v) => ({ value: v, label: v }))} placeholder={false} error={form.errors[`sittings.${si}.exam_type`]} />
                                <Input label="Year" type="number" min="1980" max={new Date().getFullYear()} value={s.exam_year} onChange={(e) => update(si, { exam_year: e.target.value })} error={form.errors[`sittings.${si}.exam_year`]} required />
                                <Input label="Examination number" value={s.exam_number} onChange={(e) => update(si, { exam_number: e.target.value })} error={form.errors[`sittings.${si}.exam_number`]} required />
                            </div>
                            <div className="mt-5 space-y-2">
                                <div className="grid grid-cols-[minmax(0,1fr)_7rem_2.5rem] gap-2 text-xs font-medium text-muted"><span>Subject</span><span>Grade</span><span /></div>
                                {s.results.map((r, ri) => (
                                    <div key={ri} className="grid grid-cols-[minmax(0,1fr)_7rem_2.5rem] items-center gap-2">
                                        <input className="field-input" value={r.subject} onChange={(e) => updateResult(si, ri, { subject: e.target.value })} placeholder="e.g. Economics" aria-label={`Subject ${ri + 1}`} />
                                        <select className="field-input" value={r.grade} onChange={(e) => updateResult(si, ri, { grade: e.target.value })} aria-label={`Grade ${ri + 1}`}>
                                            <option value="">—</option>
                                            {grades.map((g) => <option key={g} value={g}>{g}</option>)}
                                        </select>
                                        {editable && (
                                            <button type="button" className="rounded p-2 text-muted hover:bg-torch-50 hover:text-torch-600" onClick={() => update(si, { results: s.results.filter((_, j) => j !== ri) })} aria-label="Remove subject">
                                                <Trash2 className="size-4" />
                                            </button>
                                        )}
                                    </div>
                                ))}
                                {editable && s.results.length < 5 && (
                                    <Button type="button" variant="ghost" size="sm" icon={Plus} onClick={() => update(si, { results: [...s.results, { subject: '', grade: '' }] })}>Add subject</Button>
                                )}
                            </div>
                        </Panel>
                    ))}

                    {editable && (
                        <div className="flex flex-wrap justify-between gap-2">
                            {sittings.length < 2 ? (
                                <Button type="button" variant="secondary" icon={Plus} onClick={() => form.setData('sittings', [...sittings, blankSitting()])}>{sittings.length === 0 ? 'Add A-level results' : 'Add a second sitting'}</Button>
                            ) : <span />}
                            <Button type="submit" size="lg" loading={form.processing}>Save and continue</Button>
                        </div>
                    )}
                </fieldset>
            </form>
        </PortalLayout>
    );
}
