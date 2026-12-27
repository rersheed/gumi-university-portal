import { Link, router } from '@inertiajs/react';
import { ChartColumn, Printer } from 'lucide-react';
import { useState } from 'react';
import { Button, Dialog, PageHeader, Panel, Select } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

function ExamCardsDialog({ programmes, onClose }) {
    const [f, setF] = useState({ programme: '', level: 100, semester: 1, paid_only: 1 });
    return (
        <Dialog open onClose={onClose} title="Generate exam cards for a class" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button icon={Printer} disabled={!f.programme} onClick={() => router.get('/staff/reports/exam-cards', f)}>Generate</Button></>}>
            <Select label="Programme" value={f.programme} onChange={(e) => setF({ ...f, programme: e.target.value })} options={programmes.map((p) => ({ value: p.id, label: p.name }))} placeholder="Choose a programme" />
            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                <Select label="Level" value={f.level} onChange={(e) => setF({ ...f, level: e.target.value })} placeholder={false} options={[100, 200, 300, 400, 500, 600, 700, 800, 900].map((l) => ({ value: l, label: `${l} level` }))} />
                <Select label="Semester" value={f.semester} onChange={(e) => setF({ ...f, semester: e.target.value })} placeholder={false} options={[{ value: 1, label: 'First' }, { value: 2, label: 'Second' }]} />
            </div>
            <label className="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" checked={!!f.paid_only} onChange={(e) => setF({ ...f, paid_only: e.target.checked ? 1 : 0 })} className="accent-forest-800" /> Only students whose fees are paid</label>
        </Dialog>
    );
}

export default function Index({ groups, canBulkCards, programmes = [] }) {
    const [cards, setCards] = useState(false);
    return (
        <PortalLayout title="Reports">
            <PageHeader title="Reports" description="Every report from the old portal. Filter on screen, then download the full list as a spreadsheet (CSV)."
                actions={canBulkCards && <Button variant="secondary" icon={Printer} onClick={() => setCards(true)}>Generate class exam cards</Button>} />
            <div className="grid gap-6 lg:grid-cols-2">
                {groups.map((g) => (
                    <Panel key={g.group} title={g.group} padded={false}>
                        <ul className="divide-y divide-line">
                            {g.reports.map((r) => (
                                <li key={r.key}>
                                    <Link href={`/staff/reports/${r.key}`} className="flex items-start gap-3 px-5 py-3.5 hover:bg-forest-50/60">
                                        <ChartColumn className="mt-0.5 size-4 shrink-0 text-forest-700" aria-hidden />
                                        <span><span className="block font-semibold text-forest-950">{r.title}</span><span className="text-sm text-muted">{r.description}</span></span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                ))}
            </div>
            {cards && <ExamCardsDialog programmes={programmes} onClose={() => setCards(false)} />}
        </PortalLayout>
    );
}
