import { router, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, Button, Checkbox, Dialog, EmptyState, Input, PageHeader, Panel, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

function Editor({ faq, onClose }) {
    const form = useForm({ question: faq?.question || '', answer: faq?.answer || '', is_published: faq?.is_published ?? true });
    const save = () => (faq
        ? form.put(`/staff/website/faqs/${faq.id}`, { preserveScroll: true, onSuccess: onClose })
        : form.post('/staff/website/faqs', { preserveScroll: true, onSuccess: onClose }));
    return (
        <Dialog open size="lg" onClose={onClose} title={faq ? 'Edit question' : 'Add a question'} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={save}>Save</Button></>}>
            <div className="space-y-4">
                <Input label="Question" value={form.data.question} onChange={(e) => form.setData('question', e.target.value)} error={form.errors.question} required />
                <Textarea label="Answer" rows={5} value={form.data.answer} onChange={(e) => form.setData('answer', e.target.value)} error={form.errors.answer} required />
                <Checkbox label="Published on the Contact page" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} />
            </div>
        </Dialog>
    );
}

export default function Faqs({ faqs }) {
    const [editing, setEditing] = useState(null);
    const move = (f, direction) => router.post(`/staff/website/faqs/${f.id}/move`, { direction }, { preserveScroll: true });

    return (
        <PortalLayout title="Common questions">
            <PageHeader title="Common questions" description="Shown on the public Contact page in this order. The first is shown open." actions={<Button icon={Plus} onClick={() => setEditing('new')}>Add a question</Button>} />
            <Panel padded={faqs.length === 0}>
                {faqs.length === 0 ? <EmptyState title="No questions yet" /> : (
                    <ol className="divide-y divide-line">
                        {faqs.map((f, i) => (
                            <li key={f.id} className="flex flex-wrap items-start gap-3 px-5 py-4">
                                <div className="flex flex-col gap-1">
                                    <Button size="sm" variant="ghost" icon={ArrowUp} disabled={i === 0} onClick={() => move(f, 'up')} aria-label="Move up" />
                                    <Button size="sm" variant="ghost" icon={ArrowDown} disabled={i === faqs.length - 1} onClick={() => move(f, 'down')} aria-label="Move down" />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <p className="font-semibold text-forest-950">{f.question} {!f.is_published && <Badge tone="grey" className="ml-1">Not published</Badge>}</p>
                                    <p className="mt-1 line-clamp-2 text-sm text-muted">{f.answer}</p>
                                </div>
                                <div className="flex gap-2">
                                    <Button size="sm" variant="secondary" icon={Pencil} onClick={() => setEditing(f)}>Edit</Button>
                                    <Button size="sm" variant="danger-ghost" icon={Trash2} onClick={() => confirm('Remove this question?') && router.delete(`/staff/website/faqs/${f.id}`, { preserveScroll: true })} aria-label="Remove" />
                                </div>
                            </li>
                        ))}
                    </ol>
                )}
            </Panel>
            {editing && <Editor faq={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />}
        </PortalLayout>
    );
}
