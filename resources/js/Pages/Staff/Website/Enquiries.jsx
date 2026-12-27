import { router } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Details, Dialog, EmptyState, PageHeader, Pagination, Panel, Table, Tabs } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

const tone = { new: 'gold', answered: 'green', closed: 'grey' };

function Open({ enquiry, statuses, onClose }) {
    const setStatus = (status) => router.put(`/staff/website/enquiries/${enquiry.id}`, { status }, { preserveScroll: true, onSuccess: onClose });
    const subject = encodeURIComponent(`Re: your enquiry about ${enquiry.topic_label.toLowerCase()}`);
    const body = encodeURIComponent(`Dear ${enquiry.name},\n\n\n\n> ${enquiry.message.split('\n').join('\n> ')}`);

    return (
        <Dialog open size="lg" onClose={onClose} title={enquiry.topic_label}
            footer={<>
                {Object.entries(statuses).filter(([k]) => k !== enquiry.status).map(([k, label]) => (
                    <Button key={k} variant={k === 'answered' ? 'primary' : 'secondary'} onClick={() => setStatus(k)}>Mark {label.toLowerCase()}</Button>
                ))}
            </>}>
            <Details items={[['From', enquiry.name], ['Email', enquiry.email], ['JAMB / application no.', enquiry.jamb_reg_no || '—'], ['Received', enquiry.received], ['Status', statuses[enquiry.status]], ['Handled', enquiry.handled || '—']]} />
            <p className="mt-5 rounded-md bg-paper p-4 text-sm leading-relaxed whitespace-pre-line">{enquiry.message}</p>
            <Button className="mt-4" icon={Mail} href={`mailto:${enquiry.email}?subject=${subject}&body=${body}`} as="a" variant="secondary">Reply by email</Button>
            <p className="mt-2 text-xs text-muted">Replies go from your own email. Mark the enquiry answered once you have replied.</p>
        </Dialog>
    );
}

export default function Enquiries({ enquiries, counts, status, statuses }) {
    const [open, setOpen] = useState(null);
    const tabs = [...Object.entries(statuses).map(([k, label]) => ({ value: k, label, count: counts[k] ?? 0, href: `/staff/website/enquiries?status=${k}` })), { value: 'all', label: 'All', href: '/staff/website/enquiries?status=all' }];

    return (
        <PortalLayout title="Enquiries">
            <PageHeader title="Enquiries" description="Questions sent from the public Contact page. New enquiries are also emailed to the Admissions office address in Website settings." />
            <Tabs current={status} items={tabs} />
            <Panel padded={false}>
                {enquiries.data.length === 0 ? <div className="p-5"><EmptyState title="Nothing here" /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>From</th><th>Topic</th><th>Received</th><th>Status</th><th /></tr></thead>
                            <tbody>
                                {enquiries.data.map((e) => (
                                    <tr key={e.id}>
                                        <td><span className="font-semibold">{e.name}</span><span className="block text-xs text-muted">{e.email}</span></td>
                                        <td className="text-sm">{e.topic_label}<span className="block line-clamp-1 text-xs text-muted">{e.message}</span></td>
                                        <td className="text-sm whitespace-nowrap">{e.received}</td>
                                        <td><Badge tone={tone[e.status]}>{statuses[e.status]}</Badge></td>
                                        <td className="text-right"><Button size="sm" variant="secondary" onClick={() => setOpen(e)}>Open</Button></td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={enquiries} /></div>
            </Panel>
            {open && <Open enquiry={open} statuses={statuses} onClose={() => setOpen(null)} />}
        </PortalLayout>
    );
}
