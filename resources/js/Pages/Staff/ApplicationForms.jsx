import { router, useForm } from '@inertiajs/react';
import { CalendarPlus, Save } from 'lucide-react';
import { Badge, Button, Checkbox, Input, PageHeader, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

const fmt = (iso) => (iso ? new Date(`${iso}T00:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : null);
const addDays = (iso, days) => {
    const base = new Date(`${iso}T00:00:00`);
    base.setDate(base.getDate() + days);
    return base.toISOString().slice(0, 10);
};

const STATE = {
    open: { tone: 'active', text: (w) => (w.closes_on ? `Open until ${fmt(w.closes_on)}` : 'Open, no closing date') },
    upcoming: { tone: 'pending', text: (w) => `Opens ${fmt(w.opens_on)}` },
    ended: { tone: 'not_admitted', text: (w) => `Closed on ${fmt(w.closes_on)}. Extend the closing date to reopen` },
    off: { tone: 'draft', text: () => 'Switched off' },
};

/** Opening and closing dates for one form. A later closing date extends it; the switch turns it off at once. */
function Window({ form }) {
    const w = form.window;
    const edit = useForm({ is_open: w.is_open, opens_on: w.opens_on || '', closes_on: w.closes_on || '' });
    const today = new Date().toISOString().slice(0, 10);
    const save = (data = edit.data) => router.put(`/staff/forms/${form.slug}`, { ...data, opens_on: data.opens_on || null, closes_on: data.closes_on || null }, {
        preserveScroll: true,
        onError: (errors) => edit.setError(errors),
    });
    // Extending counts from the current closing date, or from today if the form has already closed.
    const extend = (days) => {
        const from = w.closes_on && w.closes_on >= today ? w.closes_on : today;
        const next = { ...edit.data, is_open: true, closes_on: addDays(from, days) };
        edit.setData(next);
        save(next);
    };
    const state = STATE[w.state] ?? STATE.off;

    return (
        <div className="basis-full rounded-md border border-line bg-paper/60 p-4">
            <div className="mb-3 flex flex-wrap items-center gap-2">
                <Badge status={state.tone}>{state.text(w)}</Badge>
                {w.state === 'open' && !form.offered && (
                    <span className="text-sm font-medium text-amber-700">Hidden from applicants: no programme is open on this form. Open at least one programme below.</span>
                )}
            </div>
            <div className="grid items-end gap-4 sm:grid-cols-[auto_1fr_1fr_auto]">
                <Checkbox label="Form switched on" checked={!!edit.data.is_open} onChange={(e) => edit.setData('is_open', e.target.checked)} />
                <Input label="Opening date" type="date" value={edit.data.opens_on} onChange={(e) => edit.setData('opens_on', e.target.value)} error={edit.errors.opens_on} hint="Leave blank to open at once" />
                <Input label="Closing date" type="date" value={edit.data.closes_on} onChange={(e) => edit.setData('closes_on', e.target.value)} error={edit.errors.closes_on} hint="Applications close at the end of this day" />
                <Button icon={Save} onClick={() => save()}>Save dates</Button>
            </div>
            <div className="mt-3 flex flex-wrap items-center gap-2">
                <span className="text-xs font-medium text-muted">Extend the closing date:</span>
                {[[7, '1 week'], [14, '2 weeks'], [30, '1 month']].map(([days, label]) => (
                    <Button key={days} size="sm" variant="secondary" icon={CalendarPlus} onClick={() => extend(days)}>+ {label}</Button>
                ))}
            </div>
        </div>
    );
}

export default function ApplicationForms({ sessionName, forms }) {
    return (
        <PortalLayout title="Application forms">
            <PageHeader
                title="Application forms"
                description={sessionName ? `Set when each form you are responsible for opens and closes in the ${sessionName} session. After the closing date nobody can start or submit an application; extend the date to reopen.` : 'There is no current session.'}
            />
            <Panel padded={false}>
                <ul>
                    {forms.map((form) => (
                        <li key={form.slug} className="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 last:border-b-0">
                            <span>
                                <span className="text-xs font-semibold tracking-wide text-forest-800 uppercase">{form.kind_label}{form.within ? ` · ${form.within}` : ''}</span>
                                <span className="block font-semibold text-forest-950">{form.name}</span>
                                <span className="block text-sm text-muted">{form.audience}</span>
                            </span>
                            <Window form={form} />
                            {form.programmes?.length > 0 && (
                                <ul className="basis-full">
                                    {form.programmes.map((programme) => (
                                        <li key={programme.code} className="flex flex-wrap items-center justify-between gap-2 border-t border-line py-2">
                                            <span>
                                                <span className="font-medium text-forest-950">{programme.name}</span>
                                                <span className="ml-2 text-sm text-muted">{programme.faculty}</span>
                                            </span>
                                            <button
                                                type="button"
                                                className="rounded-full"
                                                aria-pressed={programme.open}
                                                onClick={() => router.put(`/staff/forms/${form.slug}/programmes/${programme.code}`, { is_open: !programme.open }, { preserveScroll: true })}
                                            >
                                                <Badge status={programme.open ? 'active' : 'draft'}>{programme.open ? 'Accepting — click to close' : 'Closed — click to open'}</Badge>
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </li>
                    ))}
                </ul>
            </Panel>
        </PortalLayout>
    );
}
