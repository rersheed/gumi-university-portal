import { Link } from '@inertiajs/react';
import { Sheet } from 'lucide-react';
import { Badge, Button, EmptyState, Panel, Stat, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date, money, sentence } from '@/lib/format';

export default function Dashboard({ staff, tiles, myCourses, leave, announcements }) {
    return (
        <PortalLayout title="Dashboard">
            <div className="mb-6">
                <p className="text-sm text-muted">Good to see you, {staff.first_name}</p>
                <h1 className="text-2xl font-semibold text-forest-950 sm:text-3xl">{staff.name}</h1>
                <p className="mt-1 text-sm text-muted">{[staff.rank, staff.unit].filter(Boolean).join(', ')}</p>
                {staff.roles.length > 0 && (
                    <div className="mt-3 flex flex-wrap gap-1.5">{staff.roles.map((r) => <Badge key={r} tone="green">{r}</Badge>)}</div>
                )}
            </div>

            {tiles.length > 0 && (
                <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {tiles.map((t) => <Stat key={t.label} label={t.label} value={t.money ? money(t.value) : t.value.toLocaleString()} href={t.href} />)}
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <Panel title="My courses this session" padded={myCourses.length === 0} actions={<Button size="sm" variant="secondary" href="/exams" icon={Sheet}>Exams portal</Button>}>
                    {myCourses.length === 0 ? (
                        <p className="text-sm text-muted">You have no course allocations this session. Your Head of Department assigns courses.</p>
                    ) : (
                        <div className="px-5">
                            <Table>
                                <thead><tr><th>Course</th><th className="num">Students</th><th>Score sheet</th><th /></tr></thead>
                                <tbody>
                                    {myCourses.map((c) => (
                                        <tr key={c.id}>
                                            <td><span className="font-semibold">{c.code}</span> <span className="text-muted">{c.title}</span></td>
                                            <td className="num">{c.students}</td>
                                            <td><Badge tone="grey">{c.sheet_status}</Badge></td>
                                            <td className="text-right"><Link href={`/exams/sheets/${c.code}`} className="text-sm font-semibold text-forest-800 hover:underline">Open</Link></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        </div>
                    )}
                </Panel>

                <div className="space-y-6">
                    <Panel title="My leave" actions={<Button size="sm" variant="ghost" href="/staff/leave">Request leave</Button>}>
                        {leave.length === 0 ? <p className="text-sm text-muted">No leave requests.</p> : (
                            <ul className="space-y-3 text-sm">
                                {leave.map((l) => (
                                    <li key={l.id} className="flex items-center justify-between gap-2">
                                        <span>{sentence(l.type)} leave, {date(l.starts_on)}</span>
                                        <Badge status={l.status}>{sentence(l.status)}</Badge>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                    <Panel title="Notices">
                        {announcements.length === 0 ? <p className="text-sm text-muted">No notices right now.</p> : (
                            <ul className="space-y-4">
                                {announcements.map((a) => (
                                    <li key={a.id}>
                                        <p className="text-xs text-muted">{date(a.published_at)}</p>
                                        <p className="font-semibold text-forest-950">{a.title}</p>
                                        <p className="line-clamp-3 text-sm text-ink/80">{a.body}</p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>
            </div>
        </PortalLayout>
    );
}
