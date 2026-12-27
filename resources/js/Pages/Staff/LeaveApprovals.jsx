import { router } from '@inertiajs/react';
import { Badge, Button, EmptyState, PageHeader, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date, sentence } from '@/lib/format';

export default function LeaveApprovals({ requests }) {
    const decide = (r, decision) => {
        const comment = decision === 'rejected' ? prompt('Reason for rejecting this request:') : '';
        if (decision === 'rejected' && !comment) return;
        router.post(`/staff/leave/${r.id}/decide`, { decision, comment }, { preserveScroll: true });
    };

    return (
        <PortalLayout title="Leave approvals">
            <PageHeader title="Leave approvals" description="Pending requests are listed first." />
            <Panel padded={requests.length === 0}>
                {requests.length === 0 ? <EmptyState title="Nothing to review" /> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Staff</th><th>Type</th><th>Dates</th><th className="num">Days</th><th>Reason</th><th>Status</th></tr></thead>
                            <tbody>
                                {requests.map((r) => (
                                    <tr key={r.id}>
                                        <td><span className="font-semibold">{r.staff.full_name}</span><span className="block text-xs text-muted">{r.staff.staff_no}, {r.staff.department?.name}</span></td>
                                        <td>{sentence(r.type)}</td>
                                        <td className="whitespace-nowrap">{date(r.starts_on)} to {date(r.ends_on)}</td>
                                        <td className="num">{r.days}</td>
                                        <td className="max-w-xs text-sm text-muted">{r.reason}</td>
                                        <td>
                                            {r.status === 'pending' ? (
                                                <div className="flex gap-1">
                                                    <Button size="sm" onClick={() => decide(r, 'approved')}>Approve</Button>
                                                    <Button size="sm" variant="danger-ghost" onClick={() => decide(r, 'rejected')}>Reject</Button>
                                                </div>
                                            ) : <Badge status={r.status}>{sentence(r.status)}</Badge>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
            </Panel>
        </PortalLayout>
    );
}
