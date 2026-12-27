import { Printer } from 'lucide-react';
import { Badge, Button, EmptyState, PageHeader, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { publicKey, semesterName } from '@/lib/format';

export default function RegistrationHistory({ sessions }) {
    return (
        <PortalLayout title="Previous registrations">
            <PageHeader title="Previous registrations" description="Every session you have registered courses in. Reprint any session's course form." />
            {sessions.length === 0 ? <EmptyState title="No registrations yet" /> : (
                <div className="space-y-6">
                    {sessions.map((s) => (
                        <Panel key={s.session_id} title={`${s.session} session`} description={`${s.level} level`}
                            actions={<Button size="sm" variant="secondary" icon={Printer} href={`/student/courses/form?session=${publicKey(s.session)}`}>Course form</Button>}>
                            <div className="grid gap-6 lg:grid-cols-2">
                                {s.semesters.map((sem) => (
                                    <div key={sem.semester}>
                                        <p className="mb-1 text-sm font-semibold text-forest-900">{semesterName(sem.semester)}, {sem.units} units</p>
                                        <Table>
                                            <tbody>
                                                {sem.courses.map((c) => (
                                                    <tr key={c.code}>
                                                        <td className="w-24 font-semibold">{c.code}</td>
                                                        <td>{c.title}{c.carryover && <Badge tone="red" className="ml-2">Carry-over</Badge>}</td>
                                                        <td className="num w-12">{c.units}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </Table>
                                    </div>
                                ))}
                            </div>
                        </Panel>
                    ))}
                </div>
            )}
        </PortalLayout>
    );
}
