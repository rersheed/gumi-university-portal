import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { Alert, Button, Input, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import Steps from './Steps';

const blank = () => ({ name: '', occupation: '', organisation: '', email: '', phone: '', relationship: '' });

export default function Referees({ referees, count, required, editable }) {
    const initial = referees.length ? referees.map((r) => ({ ...blank(), ...r, organisation: r.organisation || '', relationship: r.relationship || '' }))
        : Array.from({ length: required ? count : 0 }, blank);
    const form = useForm({ referees: initial });
    const list = form.data.referees;
    const update = (i, k) => (e) => form.setData('referees', list.map((r, j) => (j === i ? { ...r, [k]: e.target.value } : r)));
    const err = (i, k) => form.errors[`referees.${i}.${k}`];

    return (
        <PortalLayout title="Referees">
            <Steps current="/apply/referees" />
            {!editable && <Alert className="mb-5">Your application has been submitted, so referees can no longer be changed.</Alert>}
            {(form.errors.referees) && <Alert tone="red" className="mb-5">{form.errors.referees}</Alert>}
            <form onSubmit={(e) => { e.preventDefault(); form.put('/apply/referees'); }} noValidate>
                <fieldset disabled={!editable} className="space-y-6">
                    <p className="text-sm text-muted">
                        {required ? `Give ${count} referee${count > 1 ? 's' : ''}` : `You may give up to ${count} referee${count > 1 ? 's' : ''}`} who know your work or studies, such as a lecturer or employer.
                        They may be contacted by the University.
                    </p>
                    {list.map((r, i) => (
                        <Panel
                            key={i}
                            title={`Referee ${i + 1}`}
                            actions={editable && (!required || list.length > count) && <Button type="button" variant="danger-ghost" size="sm" icon={Trash2} onClick={() => form.setData('referees', list.filter((_, j) => j !== i))}>Remove</Button>}
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Input label="Full name" value={r.name} onChange={update(i, 'name')} error={err(i, 'name')} required />
                                <Input label="Occupation or position" value={r.occupation} onChange={update(i, 'occupation')} error={err(i, 'occupation')} placeholder="e.g. Senior Lecturer" required />
                                <Input label="Organisation" value={r.organisation} onChange={update(i, 'organisation')} error={err(i, 'organisation')} />
                                <Input label="Relationship to you" value={r.relationship} onChange={update(i, 'relationship')} error={err(i, 'relationship')} placeholder="e.g. Former supervisor" />
                                <Input label="Email" type="email" value={r.email} onChange={update(i, 'email')} error={err(i, 'email')} required />
                                <Input label="Phone number" type="tel" value={r.phone} onChange={update(i, 'phone')} error={err(i, 'phone')} required />
                            </div>
                        </Panel>
                    ))}
                    {editable && (
                        <div className="flex flex-wrap justify-between gap-2">
                            {list.length < count ? <Button type="button" variant="secondary" icon={Plus} onClick={() => form.setData('referees', [...list, blank()])}>Add a referee</Button> : <span />}
                            <Button type="submit" size="lg" loading={form.processing}>Save and continue</Button>
                        </div>
                    )}
                </fieldset>
            </form>
        </PortalLayout>
    );
}
