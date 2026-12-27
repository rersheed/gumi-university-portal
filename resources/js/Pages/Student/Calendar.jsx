import clsx from 'clsx';
import { EmptyState, PageHeader, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { date } from '@/lib/format';

const tone = { registration: 'bg-gold-400', exams: 'bg-torch-600', holiday: 'bg-forest-200', academic: 'bg-forest-700', other: 'bg-muted' };

export default function Calendar({ session, events, categories }) {
    const today = new Date().toISOString().slice(0, 10);
    const months = events.reduce((acc, e) => {
        const key = new Date(e.starts_on).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
        (acc[key] ||= []).push(e);
        return acc;
    }, {});

    return (
        <PortalLayout title="Academic calendar">
            <PageHeader title={`Academic calendar, ${session}`} description="Key dates for registration, lectures, examinations and holidays." />
            <div className="mb-5 flex flex-wrap gap-4 text-xs text-muted">
                {Object.entries(categories).map(([k, l]) => <span key={k} className="inline-flex items-center gap-1.5"><span className={clsx('size-2.5 rounded-full', tone[k])} />{l}</span>)}
            </div>
            {events.length === 0 ? <EmptyState title="The calendar has not been published yet" /> : (
                <div className="space-y-6">
                    {Object.entries(months).map(([month, list]) => (
                        <Panel key={month} title={month} padded={false}>
                            <ul className="divide-y divide-line">
                                {list.map((e) => {
                                    const past = (e.ends_on || e.starts_on) < today;
                                    const now = e.starts_on <= today && (e.ends_on || e.starts_on) >= today;
                                    return (
                                        <li key={e.id} className={clsx('flex items-center gap-4 px-5 py-3', past && 'opacity-55', now && 'bg-gold-50')}>
                                            <span className={clsx('size-2.5 shrink-0 rounded-full', tone[e.category])} />
                                            <span className="w-48 shrink-0 text-sm tabular-nums">{date(e.starts_on)}{e.ends_on && e.ends_on !== e.starts_on ? ` – ${date(e.ends_on)}` : ''}</span>
                                            <span className="font-medium">{e.title}</span>
                                            {now && <span className="ml-auto text-xs font-semibold text-[#6b5200]">Now</span>}
                                        </li>
                                    );
                                })}
                            </ul>
                        </Panel>
                    ))}
                </div>
            )}
        </PortalLayout>
    );
}
