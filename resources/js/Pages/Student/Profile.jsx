import { router, useForm } from '@inertiajs/react';
import { Camera, PenLine, Plus, Printer, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { Avatar, Button, Details, Dialog, Input, Panel, Select, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';

function SchoolDialog({ onClose }) {
    const form = useForm({ name: '', qualification: '', from_year: '', to_year: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    return (
        <Dialog open onClose={onClose} title="Add a school attended" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post('/student/profile/schools', { preserveScroll: true, onSuccess: onClose })}>Save school</Button></>}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Input className="sm:col-span-2" label="School name" value={form.data.name} onChange={set('name')} error={form.errors.name} required />
                <Input className="sm:col-span-2" label="Qualification obtained" placeholder="e.g. SSCE, ND, Diploma" value={form.data.qualification} onChange={set('qualification')} error={form.errors.qualification} />
                <Input label="From (year)" type="number" value={form.data.from_year} onChange={set('from_year')} error={form.errors.from_year} />
                <Input label="To (year)" type="number" value={form.data.to_year} onChange={set('to_year')} error={form.errors.to_year} />
            </div>
        </Dialog>
    );
}

export default function Profile({ record, contact, schools = [] }) {
    const [addingSchool, setAddingSchool] = useState(false);
    const signature = useRef();
    const form = useForm({
        email: contact.email || '', phone: contact.phone || '', religion: contact.religion || '', marital_status: contact.marital_status || '',
        contact_address: contact.contact_address || '', permanent_address: contact.permanent_address || '',
        nok_name: contact.nok_name || '', nok_relationship: contact.nok_relationship || '', nok_phone: contact.nok_phone || '', nok_address: contact.nok_address || '',
        sponsor_name: contact.sponsor_name || '', sponsor_relationship: contact.sponsor_relationship || '', sponsor_phone: contact.sponsor_phone || '',
    });
    const pw = useForm({ current_password: '', password: '', password_confirmation: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const photo = useRef();

    return (
        <PortalLayout title="Profile">
            <div className="grid gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
                <div className="space-y-6">
                    <Panel>
                        <div className="flex flex-col items-center text-center">
                            <Avatar src={record.photo_url} initials={record.name.slice(0, 1)} size="xl" />
                            <h1 className="mt-3 text-lg font-semibold text-forest-950">{record.name}</h1>
                            <p className="text-sm text-muted">{record.matric_no}</p>
                            <input ref={photo} type="file" accept="image/jpeg,image/png" className="sr-only" onChange={(e) => e.target.files[0] && router.post('/student/profile/photo', { photo: e.target.files[0] }, { forceFormData: true, preserveScroll: true })} />
                            <Button className="mt-3" size="sm" variant="secondary" icon={Camera} onClick={() => photo.current.click()}>Change photo</Button>
                            <div className="mt-4 w-full rounded-md border border-dashed border-line p-3">
                                <p className="text-xs text-muted">Signature</p>
                                {record.signature_url ? <img src={record.signature_url} alt="Your signature" className="mx-auto my-2 h-12 object-contain" /> : <p className="my-2 text-xs text-muted">Not uploaded. It is printed on your forms.</p>}
                                <input ref={signature} type="file" accept="image/jpeg,image/png" className="sr-only" onChange={(e) => e.target.files[0] && router.post('/student/profile/signature', { signature: e.target.files[0] }, { forceFormData: true, preserveScroll: true })} />
                                <Button size="sm" variant="ghost" icon={PenLine} onClick={() => signature.current.click()}>{record.signature_url ? 'Replace signature' : 'Upload signature'}</Button>
                            </div>
                        </div>
                        <div className="mt-5 border-t border-line pt-5">
                            <Details columns={1} items={[
                                ['Programme', record.programme], ['Department', record.department], ['Faculty', record.faculty],
                                ['Level', `${record.level} level`], ['Entry', record.entry], ['Sex', record.gender], ['Date of birth', record.date_of_birth], ['State and LGA of origin', record.origin],
                            ]} />
                            <p className="mt-4 text-xs text-muted">To correct any of these, contact the Registry.</p>
                        </div>
                    </Panel>

                    <Panel title="Print forms">
                        <div className="grid gap-2">
                            {[['sif', 'Student information form (SIF)'], ['medical', 'Medical form'], ['oath', 'Matriculation oath form'], ['admission-letter', 'Admission letter']].map(([k, l]) => (
                                <Button key={k} variant="secondary" size="sm" icon={Printer} href={`/student/forms/${k}`} className="justify-start">{l}</Button>
                            ))}
                        </div>
                    </Panel>

                    <Panel title="Change password">
                        <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); pw.put('/student/password', { onSuccess: () => pw.reset() }); }}>
                            <Input label="Current password" type="password" value={pw.data.current_password} onChange={(e) => pw.setData('current_password', e.target.value)} error={pw.errors.current_password} autoComplete="current-password" />
                            <Input label="New password" type="password" value={pw.data.password} onChange={(e) => pw.setData('password', e.target.value)} error={pw.errors.password} autoComplete="new-password" />
                            <Input label="Confirm new password" type="password" value={pw.data.password_confirmation} onChange={(e) => pw.setData('password_confirmation', e.target.value)} autoComplete="new-password" />
                            <Button type="submit" variant="secondary" loading={pw.processing}>Change password</Button>
                        </form>
                    </Panel>
                </div>

                <form onSubmit={(e) => { e.preventDefault(); form.put('/student/profile', { preserveScroll: true }); }} className="space-y-6">
                    <Panel title="Contact">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Input label="Email" type="email" value={form.data.email} onChange={set('email')} error={form.errors.email} required />
                            <Input label="Phone" type="tel" value={form.data.phone} onChange={set('phone')} error={form.errors.phone} required />
                            <Input label="Religion" value={form.data.religion} onChange={set('religion')} error={form.errors.religion} />
                            <Select label="Marital status" value={form.data.marital_status} onChange={set('marital_status')} options={[{ value: 'single', label: 'Single' }, { value: 'married', label: 'Married' }, { value: 'other', label: 'Other' }]} />
                            <Textarea label="Contact address" value={form.data.contact_address} onChange={set('contact_address')} error={form.errors.contact_address} rows={2} required />
                            <Textarea label="Permanent home address" value={form.data.permanent_address} onChange={set('permanent_address')} error={form.errors.permanent_address} rows={2} />
                        </div>
                    </Panel>
                    <Panel title="Next of kin">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Input label="Full name" value={form.data.nok_name} onChange={set('nok_name')} error={form.errors.nok_name} required />
                            <Input label="Relationship" value={form.data.nok_relationship} onChange={set('nok_relationship')} error={form.errors.nok_relationship} placeholder="e.g. Father" required />
                            <Input label="Phone" type="tel" value={form.data.nok_phone} onChange={set('nok_phone')} error={form.errors.nok_phone} required />
                        </div>
                        <Textarea className="mt-4" label="Address" value={form.data.nok_address} onChange={set('nok_address')} error={form.errors.nok_address} rows={2} />
                    </Panel>
                    <Panel title="Sponsor">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Input label="Full name" value={form.data.sponsor_name} onChange={set('sponsor_name')} error={form.errors.sponsor_name} />
                            <Input label="Relationship" value={form.data.sponsor_relationship} onChange={set('sponsor_relationship')} error={form.errors.sponsor_relationship} />
                            <Input label="Phone" type="tel" value={form.data.sponsor_phone} onChange={set('sponsor_phone')} error={form.errors.sponsor_phone} />
                        </div>
                    </Panel>
                    <div className="flex justify-end">
                        <Button type="submit" size="lg" loading={form.processing}>Save profile</Button>
                    </div>

                    <Panel title="Schools attended" actions={<Button type="button" size="sm" variant="ghost" icon={Plus} onClick={() => setAddingSchool(true)}>Add</Button>} padded={schools.length === 0}>
                        {schools.length === 0 ? <p className="text-sm text-muted">Add your secondary school and any other institution you attended.</p> : (
                            <ul className="divide-y divide-line">
                                {schools.map((sc) => (
                                    <li key={sc.id} className="flex items-start gap-3 px-5 py-3 text-sm">
                                        <span className="w-24 shrink-0 tabular-nums text-muted">{sc.from_year}{sc.to_year ? `–${sc.to_year}` : ''}</span>
                                        <span className="flex-1"><span className="font-semibold">{sc.name}</span>{sc.qualification && <span className="block text-muted">{sc.qualification}</span>}</span>
                                        <button type="button" className="rounded p-1 text-muted hover:text-torch-600" onClick={() => confirm('Remove this school?') && router.delete(`/student/profile/schools/${sc.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </form>
                {addingSchool && <SchoolDialog onClose={() => setAddingSchool(false)} />}
            </div>
        </PortalLayout>
    );
}
