import { Link } from '@inertiajs/react';
import { EmptyState, PageHeader, Panel, SearchBox, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { publicKey } from '@/lib/format';

export default function Transcripts({ students, search }) {
    return (
        <PortalLayout title="Transcripts">
            <PageHeader title="Transcripts" description="Find a student to view or print their transcript. Only published results are included." />
            <Panel padded={false}>
                <div className="border-b border-line px-5 py-3"><SearchBox value={search} placeholder="Matric number or name" /></div>
                {!search ? <p className="px-5 py-6 text-sm text-muted">Start typing a matric number or name.</p> : students.length === 0 ? <div className="p-5"><EmptyState title="No students found" /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Matric number</th><th>Name</th><th>Programme</th><th className="num">Level</th></tr></thead>
                            <tbody>
                                {students.map((s) => (
                                    <tr key={s.id}>
                                        <td><Link href={`/exams/transcripts/${publicKey(s.matric_no)}`} className="font-semibold text-forest-900 hover:underline">{s.matric_no}</Link></td>
                                        <td>{s.name}</td><td className="text-sm">{s.programme}</td><td className="num">{s.level}</td>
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
