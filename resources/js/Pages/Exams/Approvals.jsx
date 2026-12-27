import { Link } from '@inertiajs/react';
import { Badge, EmptyState, PageHeader, Panel, Table, Tabs } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

export default function Approvals({ session, sheets, status, labels }) {
    const tabs = ['submitted', 'hod_approved', 'dean_approved', 'returned', 'published', 'all'].map((s) => ({
        value: s, label: s === 'all' ? 'All sheets' : labels[s], href: `/exams/approvals?status=${s}`,
    }));

    return (
        <PortalLayout title="Approvals">
            <PageHeader title="Result approvals" description={`Score sheets for ${session.name} move from the lecturer to the Head of Department, then the Dean, then the Examinations unit, who publishes them after the Board of Examiners.`} />
            <Tabs items={tabs} current={status} />
            {sheets.length === 0 ? <EmptyState title="Nothing in this list">Check another tab.</EmptyState> : (
                <Panel padded={false}>
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Course</th><th>Department</th><th>Lecturer</th><th className="num">Students</th><th>Submitted</th><th>Status</th></tr></thead>
                            <tbody>
                                {sheets.map((s) => (
                                    <tr key={s.id}>
                                        <td><Link href={`/exams/approvals/${s.key ?? s.code}`} className="font-semibold text-forest-900 hover:underline">{s.code}</Link><span className="block text-xs text-muted">{s.title}</span></td>
                                        <td className="text-sm">{s.department}</td>
                                        <td className="text-sm">{s.lecturer || '—'}</td>
                                        <td className="num">{s.students}</td>
                                        <td className="text-sm">{s.submitted_at || '—'}</td>
                                        <td><Badge status={s.status}>{s.status_label}</Badge></td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                </Panel>
            )}
        </PortalLayout>
    );
}
