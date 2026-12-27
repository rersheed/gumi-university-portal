import { router, useForm } from '@inertiajs/react';
import { Camera, Check, FileText, Upload } from 'lucide-react';
import { useRef } from 'react';
import { Alert, Avatar, Button, Panel } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import Steps from './Steps';

function UploadButton({ url, field = 'file', extra = {}, accept, label, icon = Upload }) {
    const input = useRef();
    const form = useForm({});
    return (
        <>
            <input
                ref={input}
                type="file"
                accept={accept}
                className="sr-only"
                onChange={(e) => {
                    const file = e.target.files?.[0];
                    if (!file) return;
                    router.post(url, { ...extra, [field]: file }, { forceFormData: true, preserveScroll: true, onStart: () => form.clearErrors() });
                    e.target.value = '';
                }}
            />
            <Button type="button" size="sm" variant="secondary" icon={icon} onClick={() => input.current.click()}>{label}</Button>
        </>
    );
}

export default function Documents({ required, photoUrl, photoLocked = true, editable, missing, errors = {} }) {
    return (
        <PortalLayout title="Photo and documents">
            <Steps current="/apply/documents" />
            {!editable && <Alert className="mb-5">Your application has been submitted, so files can no longer be replaced.</Alert>}

            <div className="grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
                <Panel title="Passport photograph">
                    <div className="flex flex-col items-center text-center">
                        <Avatar src={photoUrl} initials="?" size="xl" className="rounded-md! ring-line" />
                        <p className="mt-3 text-xs text-muted">Recent, coloured, plain light background. JPG or PNG up to 1 MB.</p>
                        {photoUrl && photoLocked ? (
                            <p className="mt-3 text-xs font-medium text-forest-800">Uploaded and locked. To change it, contact the admissions office.</p>
                        ) : photoUrl ? (
                            editable && <div className="mt-3"><UploadButton url="/apply/photo" field="photo" accept="image/jpeg,image/png" label="Replace photo" icon={Camera} /></div>
                        ) : editable && (
                            <>
                                {photoLocked && <p className="mt-2 text-xs font-medium text-torch-700">Check your photo carefully: it cannot be replaced once uploaded.</p>}
                                <div className="mt-3"><UploadButton url="/apply/photo" field="photo" accept="image/jpeg,image/png" label="Upload photo" icon={Camera} /></div>
                            </>
                        )}
                    </div>
                </Panel>

                <Panel title="Supporting documents" description="PDF, JPG or PNG, up to 2 MB each. A thesis / research proposal must be a PDF of up to 5 MB." padded={false}>
                    <ul className="divide-y divide-line">
                        {required.map((d) => (
                            <li key={d.type} className="flex flex-wrap items-center gap-3 px-5 py-4">
                                <span className={d.file ? 'text-forest-700' : 'text-muted'}>{d.file ? <Check className="size-5" /> : <FileText className="size-5" />}</span>
                                <span className="min-w-0 flex-1">
                                    <span className="block text-sm font-medium">{d.label}{d.optional && <span className="ml-1.5 font-normal text-muted">(optional)</span>}</span>
                                    {d.file ? (
                                        <a href={d.file.url} target="_blank" rel="noreferrer" className="text-xs text-forest-800 hover:underline">{d.file.name}</a>
                                    ) : (
                                        <span className="text-xs text-muted">Not uploaded</span>
                                    )}
                                </span>
                                {editable && <UploadButton url="/apply/documents" extra={{ type: d.type }} accept={d.type === 'proposal' ? '.pdf,application/pdf' : '.pdf,image/jpeg,image/png'} label={d.file ? 'Replace' : 'Upload'} />}
                            </li>
                        ))}
                    </ul>
                </Panel>
            </div>

            {editable && (
                <div className="mt-6 flex flex-wrap items-center justify-end gap-3">
                    {missing.length > 0 && <p className="text-sm text-muted">{missing.length} item{missing.length > 1 ? 's' : ''} still needed before you can submit.</p>}
                    <Button size="lg" href="/apply/preview">Preview and submit</Button>
                </div>
            )}
        </PortalLayout>
    );
}
