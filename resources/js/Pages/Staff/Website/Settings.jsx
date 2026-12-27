import { useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { Button, Input, PageHeader, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

/** Contact details and office information on the public pages. Anything left blank is hidden there. */
export default function Settings({ values, fields }) {
    const form = useForm(Object.fromEntries(fields.map((f) => [f.key, values[f.key] ?? ''])));
    const groups = [
        ['Admissions office', ['admissions_phone', 'admissions_email']],
        ['Bursary', ['bursary_phone', 'bursary_email']],
        ['Portal help desk (ICT)', ['ict_phone', 'ict_whatsapp', 'ict_email']],
        ['Visiting', ['address', 'office_hours', 'map_url']],
        ['Programmes page', ['min_utme_score']],
    ];
    const byKey = Object.fromEntries(fields.map((f) => [f.key, f]));

    return (
        <PortalLayout title="Website settings">
            <PageHeader title="Website settings" description="Shown on the public Programmes, Fees and Contact pages. Leave a field blank to hide it."
                actions={<Button icon={Save} loading={form.processing} onClick={() => form.put('/staff/website/settings', { preserveScroll: true })}>Save settings</Button>} />
            <div className="space-y-6">
                {groups.map(([title, keys]) => (
                    <Panel key={title} title={title}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            {keys.map((k) => byKey[k] && (
                                <Input key={k} label={byKey[k].label} type={byKey[k].type === 'number' ? 'number' : byKey[k].type === 'url' ? 'url' : byKey[k].type === 'email' ? 'email' : 'text'}
                                    value={form.data[k] ?? ''} onChange={(e) => form.setData(k, e.target.value)} error={form.errors[k]} hint={byKey[k].hint} />
                            ))}
                        </div>
                    </Panel>
                ))}
            </div>
            <div className="mt-6 flex justify-end"><Button icon={Save} size="lg" loading={form.processing} onClick={() => form.put('/staff/website/settings', { preserveScroll: true })}>Save settings</Button></div>
        </PortalLayout>
    );
}
