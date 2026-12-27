import { PageHeader, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

export default function InfoPage({ title, body, updatedAt }) {
    return (
        <PortalLayout title={title}>
            <PageHeader title={title} description={updatedAt ? `Last updated ${updatedAt}` : undefined} />
            <Panel>
                {body ? <div className="max-w-3xl text-[15px] leading-relaxed whitespace-pre-line">{body}</div> : <p className="text-sm text-muted">This page has not been written yet.</p>}
            </Panel>
        </PortalLayout>
    );
}
