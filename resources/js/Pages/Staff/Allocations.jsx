import { router, useForm } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Checkbox, Dialog, EmptyState, PageHeader, Panel, Select, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

export default function Allocations({ session, courses, lecturers, departments = [], department }) {
    const [course, setCourse] = useState(null);
    const form = useForm({ course_id: '', staff_id: '', is_coordinator: false });

    const open = (c) => { setCourse(c); form.setData({ course_id: c.id, staff_id: '', is_coordinator: c.lecturers.length === 0 }); };

    return (
        <PortalLayout title="Lecturer allocation">
            <PageHeader
                title="Lecturer allocation"
                description={`Who teaches and enters scores for each course in ${session}. Only assigned lecturers can enter scores.`}
                actions={departments.length > 1 && (
                    <select className="field-input min-w-[16rem]" value={department || ''} onChange={(e) => router.get('/staff/allocations', { department: e.target.value })} aria-label="Department">
                        {departments.map((d) => <option key={d.code} value={d.code}>{d.name}</option>)}
                    </select>
                )}
            />
            {courses.length === 0 ? <EmptyState title="No courses in your department" /> : (
                <Panel padded={false}>
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Course</th><th className="num">Level</th><th className="num">Sem.</th><th className="num">Students</th><th>Lecturers</th><th /></tr></thead>
                            <tbody>
                                {courses.map((c) => (
                                    <tr key={c.id}>
                                        <td><span className="font-semibold">{c.code}</span> <span className="text-sm text-muted">{c.title}</span></td>
                                        <td className="num">{c.level}</td>
                                        <td className="num">{c.semester}</td>
                                        <td className="num">{c.students}</td>
                                        <td>
                                            <div className="flex flex-wrap gap-1.5">
                                                {c.lecturers.length === 0 && <Badge tone="gold">Not assigned</Badge>}
                                                {c.lecturers.map((l) => (
                                                    <span key={l.id} className="inline-flex items-center gap-1 rounded-full bg-forest-50 py-0.5 pr-1 pl-2.5 text-xs font-medium text-forest-900">
                                                        {l.name}{l.coordinator && ' (coordinator)'}
                                                        <button className="rounded-full p-0.5 hover:bg-torch-50 hover:text-torch-600" onClick={() => confirm(`Remove ${l.name} from ${c.code}?`) && router.delete(`/staff/allocations/${l.id}`, { preserveScroll: true })} aria-label={`Remove ${l.name}`}><X className="size-3" /></button>
                                                    </span>
                                                ))}
                                            </div>
                                        </td>
                                        <td className="text-right"><Button size="sm" variant="ghost" icon={Plus} onClick={() => open(c)}>Assign</Button></td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                </Panel>
            )}
            <Dialog open={!!course} onClose={() => setCourse(null)} title={course ? `Assign a lecturer to ${course.code}` : ''} footer={<><Button variant="secondary" onClick={() => setCourse(null)}>Cancel</Button><Button loading={form.processing} disabled={!form.data.staff_id} onClick={() => form.post('/staff/allocations', { preserveScroll: true, onSuccess: () => setCourse(null) })}>Assign</Button></>}>
                <div className="space-y-4">
                    <Select label="Lecturer" value={form.data.staff_id} onChange={(e) => form.setData('staff_id', e.target.value)} error={form.errors.staff_id} options={lecturers.map((l) => ({ value: l.id, label: l.name }))} />
                    <Checkbox label="Course coordinator (submits the score sheet)" checked={form.data.is_coordinator} onChange={(e) => form.setData('is_coordinator', e.target.checked)} />
                </div>
            </Dialog>
        </PortalLayout>
    );
}
