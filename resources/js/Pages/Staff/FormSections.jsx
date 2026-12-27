import { useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { Save } from 'lucide-react';
import { Badge, Button, Checkbox, PageHeader, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

const tone = { off: 'border-line text-muted', optional: 'border-gold-500 bg-gold-50 text-forest-950', required: 'border-forest-700 bg-forest-50 text-forest-900' };

/**
 * Application form setup: for each level (entry route), whether the form asks for referees, A-level results,
 * a thesis / research proposal and a guardian, and whether names and photos lock once entered.
 */
export default function FormSections({ levels, sections, modes, maxReferees, locks }) {
    const form = useForm({ levels: levels.map((l) => ({ key: l.key, sections: l.sections })), locks });
    const setMode = (li, key, patch) => form.setData('levels', form.data.levels.map((l, i) => (i === li ? { ...l, sections: { ...l.sections, [key]: { ...l.sections[key], ...patch } } } : l)));

    return (
        <PortalLayout title="Application form setup" wide>
            <PageHeader
                title="Application form setup"
                description="Choose what each level's application form asks for. Changes apply to applications still being filled in; submitted applications are not affected."
                actions={<Button icon={Save} loading={form.processing} onClick={() => form.put('/staff/form-sections', { preserveScroll: true })}>Save setup</Button>}
            />

            <Panel title="Locks" description="Applies to every level." className="mb-6">
                <div className="space-y-3">
                    <Checkbox
                        label="Lock the applicant's name once they create their account (only the admissions office can correct it)"
                        checked={form.data.locks.name}
                        onChange={(e) => form.setData('locks', { ...form.data.locks, name: e.target.checked })}
                    />
                    <Checkbox
                        label="Lock the passport photo once it is uploaded (the admissions office can release it)"
                        checked={form.data.locks.photo}
                        onChange={(e) => form.setData('locks', { ...form.data.locks, photo: e.target.checked })}
                    />
                </div>
            </Panel>

            <Panel title="Sections by level" padded={false}>
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[56rem] text-sm">
                        <thead>
                            <tr className="border-b border-line text-left">
                                <th className="px-5 py-3 font-semibold">Level</th>
                                {sections.map((s) => (
                                    <th key={s.key} className="px-3 py-3 font-semibold">
                                        {s.label}
                                        <span className="block text-xs font-normal text-muted">{s.description}</span>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {levels.map((level, li) => (
                                <tr key={level.key} className="align-top">
                                    <td className="px-5 py-4">
                                        <span className="font-semibold text-forest-950">{level.label}</span>
                                        <span className="block text-xs text-muted">{level.note}</span>
                                        {level.used_by.length > 0
                                            ? <div className="mt-1 flex flex-wrap gap-1">{level.used_by.map((u) => <Badge key={u} tone="green">{u}</Badge>)}</div>
                                            : <span className="mt-1 block text-xs text-muted">No application form uses this level yet</span>}
                                    </td>
                                    {sections.map((s) => {
                                        const value = form.data.levels[li].sections[s.key];
                                        return (
                                            <td key={s.key} className="px-3 py-4">
                                                <div className="flex flex-col gap-1">
                                                    {Object.entries(modes).map(([m, label]) => (
                                                        <label key={m} className={clsx('flex cursor-pointer items-center gap-2 rounded-md border px-2.5 py-1.5 text-xs font-semibold', value.mode === m ? tone[m] : 'border-transparent text-muted hover:border-line')}>
                                                            <input type="radio" className="sr-only" name={`${level.key}-${s.key}`} checked={value.mode === m} onChange={() => setMode(li, s.key, { mode: m })} />
                                                            {label}
                                                        </label>
                                                    ))}
                                                    {s.key === 'referees' && value.mode !== 'off' && (
                                                        <label className="mt-1 flex items-center gap-2 text-xs text-muted">
                                                            How many
                                                            <select className="field-input w-16 py-1" value={value.count} onChange={(e) => setMode(li, 'referees', { count: Number(e.target.value) })}>
                                                                {Array.from({ length: maxReferees }, (_, i) => i + 1).map((n) => <option key={n} value={n}>{n}</option>)}
                                                            </select>
                                                        </label>
                                                    )}
                                                </div>
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Panel>
            <div className="mt-6 flex justify-end">
                <Button icon={Save} size="lg" loading={form.processing} onClick={() => form.put('/staff/form-sections', { preserveScroll: true })}>Save setup</Button>
            </div>
        </PortalLayout>
    );
}
