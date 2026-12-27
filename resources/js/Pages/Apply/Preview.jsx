import { useForm } from '@inertiajs/react';
import ApplicationRecord from '@/Components/ApplicationRecord';
import { Alert, Button, Checkbox, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

export default function Preview({ applicant, olevels, alevels = [], referees = [], sections = {}, documents, payments, statements, missing, editable }) {
    const form = useForm({ declaration: false, policies: false, privacy: false });
    const accepted = form.data.declaration && form.data.policies && form.data.privacy;

    return (
        <PortalLayout title="Preview application">
            <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p className="text-sm text-muted">{applicant.application_no} · {applicant.session}</p>
                    <h1 className="text-2xl font-semibold text-forest-950 sm:text-3xl">Preview your application</h1>
                </div>
                {editable && (
                    <div className="flex flex-wrap gap-2">
                        <Button size="sm" variant="secondary" href="/apply/details">Edit details</Button>
                        <Button size="sm" variant="secondary" href="/apply/olevels">Edit results</Button>
                        <Button size="sm" variant="secondary" href="/apply/documents">Edit documents</Button>
                    </div>
                )}
            </div>

            {missing.length > 0 && (
                <Alert tone="gold" className="mb-6" title="This application is not ready to submit">
                    <ul className="mt-1 list-disc pl-4">
                        {missing.map((item) => <li key={item}>{item}</li>)}
                    </ul>
                </Alert>
            )}

            <ApplicationRecord applicant={applicant} olevels={olevels} alevels={alevels} referees={referees} sections={sections} documents={documents} payments={payments} editable={editable} />

            <div className="mt-6 space-y-6">
                {editable && missing.length === 0 && (
                    <Panel title="Before you submit">
                        <p className="mb-4 text-sm text-muted">Read each statement. The application can be submitted only after you accept all three. You will not be able to change it afterwards.</p>
                        <form onSubmit={(e) => { e.preventDefault(); form.post('/apply/submit'); }} className="space-y-3">
                            {statements.map((statement) => (
                                <div key={statement.key} className="rounded-md border border-line p-4">
                                    <Checkbox
                                        label={statement.title}
                                        checked={form.data[statement.key]}
                                        onChange={(e) => form.setData(statement.key, e.target.checked)}
                                    />
                                    <p className="mt-2 pl-6 text-sm leading-relaxed text-ink/80">{statement.body}</p>
                                    {form.errors[statement.key] && <p className="mt-2 pl-6 text-xs font-medium text-torch-600">{form.errors[statement.key]}</p>}
                                </div>
                            ))}
                            <div className="flex justify-end pt-2">
                                <Button type="submit" size="lg" disabled={!accepted} loading={form.processing}>Submit application</Button>
                            </div>
                        </form>
                    </Panel>
                )}
            </div>
        </PortalLayout>
    );
}
