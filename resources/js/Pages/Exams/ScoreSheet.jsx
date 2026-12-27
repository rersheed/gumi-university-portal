import { router, useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { Download, Save, Send, Upload } from 'lucide-react';
import { useMemo, useRef } from 'react';
import { Alert, Badge, Button, EmptyState, PageHeader, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { publicKey, semesterName } from '@/lib/format';
import { gradeFor, parseScore } from './grading';

export default function ScoreSheet({ course, session, sheet, rows, canEdit, limits, scale }) {
    const form = useForm({ scores: Object.fromEntries(rows.map((r) => [r.id, { ca: r.ca ?? '', exam: r.exam ?? '' }])) });
    const upload = useRef();
    const scores = form.data.scores;
    const q = `?session=${publicKey(session.name)}`;

    const computed = useMemo(() => rows.map((r) => {
        const ca = parseScore(scores[r.id].ca);
        const exam = parseScore(scores[r.id].exam);
        const bad = (ca !== null && (ca < 0 || ca > limits.ca)) || (exam !== null && (exam < 0 || exam > limits.exam));
        const total = ca === null && exam === null ? null : (ca ?? 0) + (exam ?? 0);
        return { ...r, total, grade: bad ? '!' : gradeFor(total, scale), bad, empty: total === null };
    }), [scores, rows]);

    const dist = useMemo(() => {
        const d = Object.fromEntries(scale.map((s) => [s.grade, 0]));
        computed.forEach((r) => { if (r.grade && d[r.grade] !== undefined) d[r.grade]++; });
        return d;
    }, [computed]);

    const missing = computed.filter((r) => r.empty).length;
    const invalid = computed.filter((r) => r.bad).length;
    const dirty = form.isDirty;

    const setScore = (id, key, value) => form.setData('scores', { ...scores, [id]: { ...scores[id], [key]: value } });

    // Enter moves to the same column on the next row, like a spreadsheet.
    const onKeyDown = (e, index, key) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        document.getElementById(`${key}-${index + (e.shiftKey ? -1 : 1)}`)?.focus();
    };

    const save = () => form.post(`/exams/sheets/${course.key ?? course.code}/scores${q}`, { preserveScroll: true });
    const submit = () => {
        if (dirty) return alert('Save your changes before submitting.');
        if (confirm(`Submit ${course.code} to your Head of Department? You will not be able to change scores unless it is returned to you.`)) {
            router.post(`/exams/sheets/${course.key ?? course.code}/submit${q}`);
        }
    };

    return (
        <PortalLayout title={`${course.code} scores`} wide>
            <PageHeader
                back={{ href: '/exams', label: 'My courses' }}
                title={`${course.code} ${course.title}`}
                description={`${session.name}, ${semesterName(course.semester).toLowerCase()}, ${course.level} level, ${course.units} units. ${rows.length} students registered.`}
                actions={
                    <>
                        {sheet && <Badge status={sheet.status} className="text-sm">{sheet.status_label}</Badge>}
                        <Button variant="secondary" icon={Download} href={`/exams/sheets/${course.key ?? course.code}/template${q}`} as="a">CSV template</Button>
                        {canEdit && (
                            <>
                                <input ref={upload} type="file" accept=".csv,text/csv" className="sr-only" onChange={(e) => { const f = e.target.files?.[0]; if (f) router.post(`/exams/sheets/${course.key ?? course.code}/upload${q}`, { file: f }, { forceFormData: true, preserveScroll: true }); e.target.value = ''; }} />
                                <Button variant="secondary" icon={Upload} onClick={() => upload.current.click()}>Upload CSV</Button>
                            </>
                        )}
                    </>
                }
            />

            {sheet?.status === 'returned' && <Alert tone="red" title="Returned for correction" className="mb-5">{sheet.return_comment}</Alert>}
            {!canEdit && sheet && !['draft', 'returned'].includes(sheet.status) && (
                <Alert tone="green" className="mb-5">This sheet was submitted{sheet.submitted_at ? ` on ${sheet.submitted_at}` : ''} and is locked while it goes through approval.</Alert>
            )}

            {rows.length === 0 ? (
                <EmptyState title="No students registered">Students appear here once they register this course in the Student portal.</EmptyState>
            ) : (
                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_16rem]">
                    <Panel padded={false}>
                        <div className="overflow-x-auto">
                            <table className="ledger">
                                <thead>
                                    <tr>
                                        <th className="w-10 pl-5">#</th><th>Matric number</th><th>Name</th>
                                        <th className="num w-28">CA /{limits.ca}</th><th className="num w-28">Exam /{limits.exam}</th>
                                        <th className="num w-20">Total</th><th className="num w-20 pr-5">Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {computed.map((r, i) => (
                                        <tr key={r.id} className={clsx(r.bad && 'bg-torch-50')}>
                                            <td className="pl-5 text-muted tabular-nums">{i + 1}</td>
                                            <td className="font-semibold whitespace-nowrap tabular-nums">{r.matric_no}</td>
                                            <td className="text-sm">{r.name}{r.carryover && <Badge tone="gold" className="ml-2">Carry-over</Badge>}</td>
                                            {['ca', 'exam'].map((k) => (
                                                <td key={k} className="num">
                                                    {canEdit ? (
                                                        <input
                                                            id={`${k}-${i}`}
                                                            type="number" inputMode="decimal" step="0.5" min="0" max={limits[k]}
                                                            value={scores[r.id][k]}
                                                            onChange={(e) => setScore(r.id, k, e.target.value)}
                                                            onKeyDown={(e) => onKeyDown(e, i, k)}
                                                            onFocus={(e) => e.target.select()}
                                                            className={clsx('field-input w-20 py-1 text-right tabular-nums', parseScore(scores[r.id][k]) > limits[k] && 'border-torch-600')}
                                                            aria-label={`${k === 'ca' ? 'CA' : 'Exam'} for ${r.matric_no}`}
                                                        />
                                                    ) : (scores[r.id][k] === '' ? '—' : scores[r.id][k])}
                                                </td>
                                            ))}
                                            <td className="num font-semibold">{r.total ?? '—'}</td>
                                            <td className={clsx('num pr-5 font-serif text-base font-semibold', r.grade === 'F' || r.grade === '!' ? 'text-torch-600' : 'text-forest-900')}>{r.grade ?? '—'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        {canEdit && (
                            <div className="sticky bottom-[5.5rem] flex flex-wrap rounded-b-lg lg:bottom-0 items-center justify-between gap-3 border-t border-line bg-white/95 px-5 py-3 backdrop-blur">
                                <p className="text-sm text-muted">
                                    {invalid > 0 ? <span className="font-semibold text-torch-600">{invalid} score{invalid > 1 ? 's are' : ' is'} out of range. </span> : null}
                                    {missing > 0 ? `${missing} student${missing > 1 ? 's' : ''} without scores. Enter 0 for anyone absent.` : 'All students have scores.'}
                                    {dirty && <span className="ml-2 font-semibold text-gold-500">Unsaved changes</span>}
                                </p>
                                <div className="flex gap-2">
                                    <Button variant="secondary" icon={Save} onClick={save} loading={form.processing} disabled={invalid > 0}>Save</Button>
                                    <Button icon={Send} onClick={submit} disabled={missing > 0 || invalid > 0}>Submit to Head of Department</Button>
                                </div>
                            </div>
                        )}
                    </Panel>

                    <aside className="space-y-4">
                        <Panel title="Grade spread">
                            <ul className="space-y-2">
                                {scale.map((s) => {
                                    const n = dist[s.grade] || 0;
                                    const pct = rows.length ? (n / rows.length) * 100 : 0;
                                    return (
                                        <li key={s.grade} className="grid grid-cols-[1.5rem_1fr_2rem] items-center gap-2 text-sm">
                                            <span className="font-serif font-semibold">{s.grade}</span>
                                            <span className="h-2 overflow-hidden rounded-full bg-paper"><span className={clsx('block h-full rounded-full', s.grade === 'F' ? 'bg-torch-600' : 'bg-forest-600')} style={{ width: `${pct}%` }} /></span>
                                            <span className="text-right tabular-nums">{n}</span>
                                        </li>
                                    );
                                })}
                            </ul>
                        </Panel>
                        <Panel title="Scale">
                            <ul className="space-y-1 text-sm">
                                {scale.map((s) => <li key={s.grade} className="flex justify-between"><span><strong>{s.grade}</strong> {s.min_score}–{s.max_score}</span><span className="text-muted">{s.point} points</span></li>)}
                            </ul>
                            <p className="mt-3 text-xs text-muted">Totals are rounded to the nearest mark before grading. Press Enter to move down a row.</p>
                        </Panel>
                    </aside>
                </div>
            )}
        </PortalLayout>
    );
}
