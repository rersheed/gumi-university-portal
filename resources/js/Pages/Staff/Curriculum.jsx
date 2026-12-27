import { router, useForm } from '@inertiajs/react';
import { Copy, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, EmptyState, PageHeader, Panel, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { semesterName } from '@/lib/format';

const statusLabel = { C: 'Compulsory', R: 'Required', E: 'Elective' };

export default function Curriculum({ programmes, programme, entries, courses, allProgrammes = [] }) {
    const [copyFrom, setCopyFrom] = useState('');
    const form = useForm({ programme_id: programme?.id || '', course_id: '', status: 'C' });
    const groups = Object.entries(entries || {}).sort(([a], [b]) => a.localeCompare(b, undefined, { numeric: true }));
    const used = new Set(groups.flatMap(([, list]) => list.map((e) => e.course_id)));

    return (
        <PortalLayout title="Curriculum">
            <PageHeader
                title="Curriculum"
                description="The courses each programme takes, by level and semester. Students see these at course registration."
                actions={
                    <select className="field-input min-w-[16rem]" value={programme?.code || ''} onChange={(e) => router.get('/staff/curriculum', { programme: e.target.value })} aria-label="Programme">
                        {programmes.map((p) => <option key={p.id} value={p.code}>{p.award} {p.name}</option>)}
                    </select>
                }
            />
            {!programme ? <EmptyState title="No programmes in your department" /> : (
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="space-y-6">
                        {groups.length === 0 && <EmptyState title="No courses yet">Add courses using the form.</EmptyState>}
                        {groups.map(([key, list]) => {
                            const [level, sem] = key.split('-');
                            return (
                                <Panel key={key} title={`${level} level, ${semesterName(sem).toLowerCase()}`} description={`${list.reduce((s, e) => s + e.course.units, 0)} units`} padded={false}>
                                    <div className="px-5">
                                        <Table>
                                            <tbody>
                                                {list.map((e) => (
                                                    <tr key={e.id}>
                                                        <td className="w-28 font-semibold">{e.course.code}</td>
                                                        <td>{e.course.title}</td>
                                                        <td className="num w-16">{e.course.units}</td>
                                                        <td className="w-32">
                                                            <select className="field-input py-1 text-xs" value={e.status} onChange={(ev) => router.put(`/staff/curriculum/${e.id}`, { status: ev.target.value }, { preserveScroll: true })} aria-label={`Status of ${e.course.code}`}>
                                                                {Object.entries(statusLabel).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                                                            </select>
                                                        </td>
                                                        <td className="w-10 text-right"><button className="rounded p-1.5 text-muted hover:text-torch-600" onClick={() => confirm(`Remove ${e.course.code}?`) && router.delete(`/staff/curriculum/${e.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button></td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </Table>
                                    </div>
                                </Panel>
                            );
                        })}
                    </div>
                    <Panel title="Add a course" className="h-fit lg:sticky lg:top-28">
                        <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); form.post('/staff/curriculum', { preserveScroll: true, onSuccess: () => form.setData('course_id', '') }); }}>
                            <Select label="Course" value={form.data.course_id} onChange={(e) => form.setData('course_id', e.target.value)} error={form.errors.course_id} options={courses.filter((c) => !used.has(c.id)).map((c) => ({ value: c.id, label: `${c.code} ${c.title} (${c.level}L, S${c.semester})` }))} />
                            <Select label="Status" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)} placeholder={false} options={Object.entries(statusLabel).map(([v, l]) => ({ value: v, label: l }))} hint="Compulsory and carry-over courses are pre-selected for students." />
                            <Button type="submit" className="w-full" loading={form.processing} disabled={!form.data.course_id}>Add to curriculum</Button>
                        </form>
                        <p className="mt-4 text-xs text-muted">The course's own level and semester decide where it appears. Create new courses under Courses.</p>
                        <div className="mt-6 border-t border-line pt-4">
                            <p className="mb-2 text-sm font-semibold">Copy from another programme</p>
                            <select className="field-input" value={copyFrom} onChange={(e) => setCopyFrom(e.target.value)} aria-label="Copy from">
                                <option value="">Choose a programme…</option>
                                {allProgrammes.filter((p) => p.id !== programme.id).map((p) => <option key={p.id} value={p.id}>{p.award} {p.name}</option>)}
                            </select>
                            <Button className="mt-2 w-full" variant="secondary" icon={Copy} disabled={!copyFrom} onClick={() => router.post('/staff/curriculum/copy', { programme_id: programme.id, from_programme_id: copyFrom }, { preserveScroll: true })}>Copy courses</Button>
                        </div>
                    </Panel>
                </div>
            )}
        </PortalLayout>
    );
}
