import { router, useForm } from '@inertiajs/react';
import { CalendarPlus, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Alert, Badge, Button, Dialog, EmptyState, Input, PageHeader, Panel, Select, Table, Tabs } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { publicKey, semesterName } from '@/lib/format';

function EntryDialog({ entry, course, session, semester, courses, onClose }) {
    const form = useForm({
        session_id: session.id, semester, course_id: entry?.course_id || course?.id || '', exam_date: entry?.exam_date || '',
        starts_at: entry?.starts_at || '09:00', ends_at: entry?.ends_at || '11:00', venue: entry?.venue || '', mode: entry?.mode || 'CBT',
    });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const save = () => entry ? form.put(`/exams/timetable/${entry.id}`, { preserveScroll: true, onSuccess: onClose }) : form.post('/exams/timetable', { preserveScroll: true, onSuccess: onClose });
    return (
        <Dialog open onClose={onClose} title={entry ? `Change ${entry.code}` : 'Schedule a paper'} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={save}>Save</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Select className="sm:col-span-2" label="Course" value={form.data.course_id} onChange={set('course_id')} error={form.errors.course_id} options={courses.map((c) => ({ value: c.id, label: `${c.code} ${c.title}` }))} disabled={!!entry} />
                <Input label="Date" type="date" value={form.data.exam_date} onChange={set('exam_date')} error={form.errors.exam_date} required />
                <Select label="Mode" value={form.data.mode} onChange={set('mode')} placeholder={false} options={[{ value: 'CBT', label: 'CBT' }, { value: 'Paper', label: 'Paper' }]} />
                <Input label="Starts" type="time" value={form.data.starts_at} onChange={set('starts_at')} error={form.errors.starts_at} />
                <Input label="Ends" type="time" value={form.data.ends_at} onChange={set('ends_at')} error={form.errors.ends_at} />
                <Input className="sm:col-span-2" label="Venue" value={form.data.venue} onChange={set('venue')} error={form.errors.venue} placeholder="e.g. CBT Centre 1" required />
            </div>
        </Dialog>
    );
}

export default function Timetable({ session, sessions, semester, entries, unscheduled, courses, clashes }) {
    const [dialog, setDialog] = useState(null);
    return (
        <PortalLayout title="Exam timetable" wide>
            <PageHeader title="Examination timetable" description="Students see their own papers under Exam timetable and print a schedule slip."
                actions={<>
                    <select className="field-input max-w-[10rem]" value={publicKey(session.name)} onChange={(e) => router.get('/exams/timetable', { session: e.target.value, semester })} aria-label="Session">
                        {sessions.map((s) => <option key={s.id} value={publicKey(s.name)}>{s.name}</option>)}
                    </select>
                    <Button icon={CalendarPlus} onClick={() => setDialog({})}>Schedule a paper</Button>
                </>} />
            <Tabs current={semester} items={[1, 2].map((s) => ({ value: s, label: semesterName(s), href: `/exams/timetable?session=${publicKey(session.name)}&semester=${s}` }))} />
            {clashes.length > 0 && <Alert tone="red" className="mb-5" title="Clashes"><ul className="list-disc pl-5">{clashes.map((c) => <li key={c}>{c}</li>)}</ul></Alert>}
            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                {entries.length === 0 ? <EmptyState title="Nothing scheduled yet" /> : (
                    <Panel padded={false}>
                        <div className="px-5">
                            <Table>
                                <thead><tr><th>Date</th><th>Time</th><th>Course</th><th>Venue</th><th>Mode</th><th className="num">Students</th><th /></tr></thead>
                                <tbody>
                                    {entries.map((e) => (
                                        <tr key={e.id}>
                                            <td className="text-sm whitespace-nowrap">{e.date_label}</td>
                                            <td className="tabular-nums whitespace-nowrap">{e.starts_at}–{e.ends_at}</td>
                                            <td><span className="font-semibold">{e.code}</span> <span className="text-sm text-muted">{e.title}</span></td>
                                            <td className="text-sm">{e.venue}</td>
                                            <td><Badge tone={e.mode === 'CBT' ? 'green' : 'grey'}>{e.mode}</Badge></td>
                                            <td className="num">{e.students}</td>
                                            <td className="text-right whitespace-nowrap">
                                                <button className="rounded p-1.5 text-muted hover:text-forest-800" onClick={() => setDialog({ entry: e })} aria-label="Edit"><Pencil className="size-4" /></button>
                                                <button className="rounded p-1.5 text-muted hover:text-torch-600" onClick={() => confirm(`Remove ${e.code} from the timetable?`) && router.delete(`/exams/timetable/${e.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        </div>
                    </Panel>
                )}
                <Panel title="Not yet scheduled" description="Courses with registered students" padded={unscheduled.length === 0}>
                    {unscheduled.length === 0 ? <p className="text-sm text-muted">Every registered course has a slot.</p> : (
                        <ul className="divide-y divide-line">
                            {unscheduled.map((c) => (
                                <li key={c.id} className="flex items-center justify-between gap-2 px-5 py-2.5 text-sm">
                                    <span><span className="font-semibold">{c.code}</span> <span className="text-xs text-muted">{c.students} students</span></span>
                                    <Button size="sm" variant="ghost" onClick={() => setDialog({ course: c })}>Schedule</Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
            {dialog && <EntryDialog entry={dialog.entry} course={dialog.course} session={session} semester={semester} courses={courses} onClose={() => setDialog(null)} />}
        </PortalLayout>
    );
}
