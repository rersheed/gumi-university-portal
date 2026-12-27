import { useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { Lock, Printer } from 'lucide-react';
import { useMemo } from 'react';
import { Alert, Badge, Button, EmptyState, PageHeader, Panel, Tabs } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

const statusLabel = { C: 'Compulsory', R: 'Required', E: 'Elective' };

export default function Courses({ session, semester, level, limits, blocked, available, registeredIds, lockedIds, hasAnyRegistration, window: regWindow, closesOn, recentChanges = [] }) {
    const mandatory = available.filter((c) => c.is_carryover || c.status === 'C').map((c) => c.id);
    const initial = registeredIds.length ? registeredIds : mandatory;
    const form = useForm({ semester, course_ids: initial });

    const selected = new Set(form.data.course_ids);
    const units = useMemo(() => available.filter((c) => selected.has(c.id)).reduce((s, c) => s + c.units, 0), [form.data.course_ids, available]);
    const overMax = units > limits.max;
    const underMin = units < Math.min(limits.min, available.reduce((s, c) => s + c.units, 0));

    const toggle = (c) => {
        if (mandatory.includes(c.id) || lockedIds.includes(c.id)) return;
        form.setData('course_ids', selected.has(c.id) ? form.data.course_ids.filter((id) => id !== c.id) : [...form.data.course_ids, c.id]);
    };

    return (
        <PortalLayout title="Course registration">
            <PageHeader
                title="Course registration"
                description={`${session} session, ${level} level. Compulsory and carry-over courses are selected for you.`}
                actions={hasAnyRegistration && <Button variant="secondary" href="/student/courses/form" icon={Printer}>Print course form</Button>}
            />
            <Tabs
                current={semester}
                items={[
                    { value: 1, label: 'First semester', href: '/student/courses?semester=1' },
                    { value: 2, label: 'Second semester', href: '/student/courses?semester=2' },
                ]}
            />

            {!blocked && regWindow && (
                <Alert tone={regWindow === 'registration' ? 'green' : 'gold'} className="mb-5">
                    {regWindow === 'registration' && `Course registration is open${closesOn ? ` until ${closesOn}` : ''}.`}
                    {regWindow === 'add_drop' && `Add and drop is open${closesOn ? ` until ${closesOn}` : ''}. You can add or drop electives; courses with scores stay.`}
                    {regWindow === 'override' && 'The portal has been opened for you by the Registry or ICT. Complete your registration now.'}
                </Alert>
            )}
            {blocked ? (
                <Alert tone="gold" title="Registration is not available">{blocked}</Alert>
            ) : available.length === 0 ? (
                <EmptyState title="No courses for this semester">Your department has not set up the curriculum for {level} level yet. Contact your level coordinator.</EmptyState>
            ) : (
                <form onSubmit={(e) => { e.preventDefault(); form.post('/student/courses', { preserveScroll: true }); }}>
                    <Panel padded={false}>
                        <ul className="divide-y divide-line">
                            {available.map((c) => {
                                const fixed = mandatory.includes(c.id) || lockedIds.includes(c.id);
                                const on = selected.has(c.id);
                                return (
                                    <li key={c.id}>
                                        <label className={clsx('flex items-start gap-3 px-4 py-3.5 sm:items-center sm:gap-4 sm:px-5', fixed ? 'cursor-default' : 'cursor-pointer hover:bg-forest-50/60', on && 'bg-forest-50/40')}>
                                            <input type="checkbox" className="mt-1 size-4 shrink-0 accent-forest-800 sm:mt-0" checked={on} disabled={fixed} onChange={() => toggle(c)} />
                                            <span className="min-w-0 flex-1">
                                                <span className="flex flex-wrap items-center gap-2">
                                                    <span className="font-semibold text-forest-950 tabular-nums">{c.code}</span>
                                                    {c.is_carryover ? <Badge tone="red">Carry-over</Badge> : <Badge tone={c.status === 'E' ? 'grey' : 'green'}>{statusLabel[c.status]}</Badge>}
                                                    {lockedIds.includes(c.id) && <Lock className="size-3.5 text-muted" aria-label="Has a score; cannot be dropped" />}
                                                </span>
                                                <span className="mt-0.5 block text-sm text-ink/80">{c.title}</span>
                                            </span>
                                            <span className="shrink-0 text-right text-sm tabular-nums">{c.units} units</span>
                                        </label>
                                    </li>
                                );
                            })}
                        </ul>
                        <div className="sticky bottom-[5.5rem] flex flex-wrap rounded-b-lg lg:bottom-0 items-center justify-between gap-3 border-t border-line bg-white/95 px-5 py-4 backdrop-blur">
                            <p className="text-sm">
                                <span className={clsx('font-serif text-2xl font-semibold tabular-nums', overMax || underMin ? 'text-torch-600' : 'text-forest-900')}>{units}</span>
                                <span className="text-muted"> units selected, allowed {limits.min} to {limits.max}</span>
                            </p>
                            <Button type="submit" size="lg" loading={form.processing} disabled={overMax}>
                                {registeredIds.length ? 'Update registration' : 'Register courses'}
                            </Button>
                        </div>
                    </Panel>
                    {form.errors.course_ids && <Alert tone="red" className="mt-4">{form.errors.course_ids}</Alert>}
                    {recentChanges.length > 0 && (
                        <Panel title="Recent changes" className="mt-6" padded={false}>
                            <ul className="divide-y divide-line text-sm">
                                {recentChanges.map((c, i) => (
                                    <li key={i} className="flex items-center justify-between px-5 py-2.5">
                                        <span><span className="font-semibold">{c.code}</span> {c.action}{c.window === 'add_drop' ? ' during add/drop' : ''}</span>
                                        <span className="text-xs text-muted">{c.at}</span>
                                    </li>
                                ))}
                            </ul>
                        </Panel>
                    )}
                </form>
            )}
        </PortalLayout>
    );
}
