import { useForm } from '@inertiajs/react';
import { ExternalLink, Pencil, X } from 'lucide-react';
import { useState } from 'react';
import { Alert, Badge, Button, Checkbox, Dialog, Input, PageHeader, Panel, Table, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

/** Topics typed one at a time; Enter or a comma adds one. */
function TagInput({ value, onChange }) {
    const [draft, setDraft] = useState('');
    const add = () => {
        const t = draft.trim().replace(/,$/, '');
        if (t && !value.includes(t)) onChange([...value, t]);
        setDraft('');
    };
    return (
        <div>
            <label htmlFor="topics" className="mb-1.5 block text-sm font-medium">What students study</label>
            <div className="flex flex-wrap gap-2 rounded-md border border-line p-2">
                {value.map((t) => (
                    <span key={t} className="inline-flex items-center gap-1 rounded-full bg-forest-50 px-3 py-1 text-sm text-forest-900">
                        {t}
                        <button type="button" onClick={() => onChange(value.filter((x) => x !== t))} aria-label={`Remove ${t}`}><X className="size-3.5" /></button>
                    </span>
                ))}
                <input id="topics" value={draft} onChange={(e) => setDraft(e.target.value)} onBlur={add}
                    onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); add(); } }}
                    placeholder="Type a topic and press Enter" className="min-w-[12rem] flex-1 px-1 py-1 text-sm outline-none" />
            </div>
        </div>
    );
}

function Editor({ programme, modes, onClose }) {
    const form = useForm({
        summary: programme.summary || '', utme_cutoff: programme.utme_cutoff ?? '', entry_modes: programme.entry_modes,
        utme_subjects: programme.utme_subjects || '', olevel_requirements: programme.olevel_requirements || '', de_requirements: programme.de_requirements || '',
        study_topics: programme.study_topics, show_publicly: programme.show_publicly,
    });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const toggleMode = (m) => form.setData('entry_modes', form.data.entry_modes.includes(m) ? form.data.entry_modes.filter((x) => x !== m) : [...form.data.entry_modes, m]);
    const utme = form.data.entry_modes.includes('UTME');

    return (
        <Dialog open size="lg" onClose={onClose} title={`Public page: ${programme.display_name}`}
            footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.put(`/staff/website/programmes/${programme.id}`, { preserveScroll: true, onSuccess: onClose })}>Save</Button></>}>
            <div className="space-y-4">
                <Textarea label="Summary" rows={3} value={form.data.summary} onChange={set('summary')} error={form.errors.summary} hint="Two sentences: who it is for and how it is taught." />
                <fieldset>
                    <legend className="mb-1.5 text-sm font-medium">Entry routes</legend>
                    <div className="flex flex-wrap gap-4">
                        {Object.entries(modes).map(([m, label]) => <Checkbox key={m} label={label} checked={form.data.entry_modes.includes(m)} onChange={() => toggleMode(m)} />)}
                    </div>
                    <p className="mt-1 text-xs text-muted">Leave all unticked to use the default for the programme's level.</p>
                </fieldset>
                {utme && (
                    <div className="grid gap-4 sm:grid-cols-[10rem_1fr]">
                        <Input label="JAMB cut-off" type="number" min="100" max="400" value={form.data.utme_cutoff} onChange={set('utme_cutoff')} error={form.errors.utme_cutoff} hint="Blank: set by department" />
                        <Textarea label="UTME subjects" rows={2} value={form.data.utme_subjects} onChange={set('utme_subjects')} error={form.errors.utme_subjects} />
                    </div>
                )}
                <Textarea label="O'level requirements" rows={2} value={form.data.olevel_requirements} onChange={set('olevel_requirements')} error={form.errors.olevel_requirements} />
                <Textarea label={utme ? 'Direct Entry requirements' : 'Qualification requirements'} rows={3} value={form.data.de_requirements} onChange={set('de_requirements')} error={form.errors.de_requirements} />
                <TagInput value={form.data.study_topics} onChange={(v) => form.setData('study_topics', v)} />
                <Checkbox label="Show on the public site" checked={form.data.show_publicly} onChange={(e) => form.setData('show_publicly', e.target.checked)} />
            </div>
        </Dialog>
    );
}

export default function Programmes({ programmes, modes }) {
    const [editing, setEditing] = useState(null);
    return (
        <PortalLayout title="Programme pages" wide>
            <PageHeader title="Programme pages" description="What each programme shows on the public Programmes pages. Fees are not set here: they come from Fee rules (Bursary)." />
            <Alert className="mb-5">The application form price, acceptance fee and school fees on the public pages are worked out from the Bursary's fee rules for the admission session.</Alert>
            <Panel padded={false}>
                <div className="px-5">
                    <Table>
                        <thead><tr><th>Programme</th><th>Department</th><th>On the public site</th><th /></tr></thead>
                        <tbody>
                            {programmes.map((p) => (
                                <tr key={p.id}>
                                    <td><span className="font-semibold">{p.display_name}</span><span className="block text-xs text-muted">{p.summary ? `${p.summary.slice(0, 80)}${p.summary.length > 80 ? '…' : ''}` : 'No summary yet'}</span></td>
                                    <td className="text-sm">{p.department || '—'}{p.department_email && <span className="block text-xs text-muted">{p.department_email}</span>}</td>
                                    <td>{p.show_publicly && p.is_active ? <Badge tone="green">Shown</Badge> : <Badge tone="grey">{p.is_active ? 'Hidden' : 'Inactive programme'}</Badge>}</td>
                                    <td className="text-right whitespace-nowrap">
                                        {p.show_publicly && p.is_active && <Button size="sm" variant="ghost" icon={ExternalLink} href={p.url} as="a" target="_blank">View public page</Button>}
                                        <Button size="sm" variant="secondary" icon={Pencil} onClick={() => setEditing(p)}>Edit</Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                </div>
            </Panel>
            {editing && <Editor programme={editing} modes={modes} onClose={() => setEditing(null)} />}
        </PortalLayout>
    );
}
