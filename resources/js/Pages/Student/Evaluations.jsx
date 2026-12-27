import { useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { Star } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Dialog, EmptyState, PageHeader, Panel, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

const scale = ['Strongly disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly agree'];

function EvaluateDialog({ course, questions, onClose }) {
    const form = useForm({ ratings: {}, comment: '' });
    const set = (q, v) => form.setData('ratings', { ...form.data.ratings, [q]: v });
    const done = Object.keys(questions).every((q) => form.data.ratings[q]);

    return (
        <Dialog open size="lg" onClose={onClose} title={`Evaluate ${course.code}`}
            footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button disabled={!done} loading={form.processing} onClick={() => form.post(`/student/exams/evaluation/${course.registration_id}`, { preserveScroll: true, onSuccess: onClose })}>Submit evaluation</Button></>}>
            <p className="mb-4 text-sm text-muted">{course.title}{course.lecturers.length > 0 && `, taught by ${course.lecturers.join(', ')}`}. Your answers are anonymous: staff see only averages.</p>
            <ol className="space-y-5">
                {Object.entries(questions).map(([q, label], i) => (
                    <li key={q}>
                        <p className="mb-2 text-sm font-medium">{i + 1}. {label}</p>
                        <div className="grid grid-cols-5 gap-1.5">
                            {scale.map((s, v) => (
                                <button key={v} type="button" onClick={() => set(q, v + 1)}
                                    className={clsx('rounded-md border px-1 py-2 text-[11px] leading-tight', form.data.ratings[q] === v + 1 ? 'border-forest-700 bg-forest-800 text-white' : 'border-line hover:border-forest-600')}>
                                    <span className="block font-serif text-base font-semibold">{v + 1}</span>{s}
                                </button>
                            ))}
                        </div>
                    </li>
                ))}
            </ol>
            <Textarea className="mt-5" label="Anything else? (optional)" value={form.data.comment} onChange={(e) => form.setData('comment', e.target.value)} error={form.errors.comment} />
            {Object.keys(form.errors).some((k) => k.startsWith('ratings')) && <p className="mt-2 text-xs text-torch-600">Answer every question.</p>}
        </Dialog>
    );
}

export default function Evaluations({ session, questions, courses }) {
    const [current, setCurrent] = useState(null);
    const left = courses.filter((c) => !c.done).length;

    return (
        <PortalLayout title="Course evaluation">
            <PageHeader title="Course evaluation" description={`Tell the University how your ${session} courses were taught. It takes about a minute per course.`} />
            {courses.length === 0 ? <EmptyState title="No registered courses this session" /> : (
                <Panel title={left ? `${left} of ${courses.length} courses to evaluate` : 'All courses evaluated. Thank you.'} padded={false}>
                    <ul className="divide-y divide-line">
                        {courses.map((c) => (
                            <li key={c.registration_id} className="flex flex-wrap items-center gap-3 px-5 py-3">
                                <span className="w-24 font-semibold">{c.code}</span>
                                <span className="min-w-0 flex-1 text-sm">{c.title}<span className="block text-xs text-muted">{c.lecturers.join(', ') || 'Lecturer not assigned'}</span></span>
                                {c.done ? <Badge status="approved">Done</Badge> : <Button size="sm" icon={Star} onClick={() => setCurrent(c)}>Evaluate</Button>}
                            </li>
                        ))}
                    </ul>
                </Panel>
            )}
            {current && <EvaluateDialog course={current} questions={questions} onClose={() => setCurrent(null)} />}
        </PortalLayout>
    );
}
