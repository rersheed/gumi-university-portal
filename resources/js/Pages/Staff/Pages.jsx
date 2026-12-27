import { useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { useState } from 'react';
import { Button, Input, PageHeader, Panel, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

function Editor({ page }) {
    const form = useForm({ title: page.title, body: page.body });
    return (
        <Panel title={page.title} description={page.updated ? `Last saved ${page.updated}` : 'Not saved yet'}>
            <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); form.put(`/staff/content/pages/${page.slug}`, { preserveScroll: true }); }}>
                <Input label="Title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} error={form.errors.title} />
                <Textarea label="Text" rows={18} value={form.data.body} onChange={(e) => form.setData('body', e.target.value)} error={form.errors.body} hint="Plain text. Blank lines start new paragraphs; start lines with • or numbers for lists." />
                <div className="flex justify-end"><Button type="submit" loading={form.processing} disabled={!form.isDirty}>Save page</Button></div>
            </form>
        </Panel>
    );
}

export default function Pages({ pages }) {
    const [slug, setSlug] = useState(pages[0]?.slug);
    const page = pages.find((p) => p.slug === slug);
    return (
        <PortalLayout title="Pages and rules">
            <PageHeader title="Pages and rules" description="Text students read in the portal: exam rules, misconduct penalties, user guide, matriculation oath and hostel rules." />
            <div className="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
                <nav className="space-y-1">
                    {pages.map((p) => (
                        <button key={p.slug} onClick={() => setSlug(p.slug)} className={clsx('block w-full rounded-md px-3 py-2 text-left text-sm', p.slug === slug ? 'bg-forest-800 text-white' : 'hover:bg-forest-50')}>{p.title}</button>
                    ))}
                </nav>
                {page && <Editor key={page.slug} page={page} />}
            </div>
        </PortalLayout>
    );
}
