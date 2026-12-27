import { router, useForm } from '@inertiajs/react';
import { Camera, Plus, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { Avatar, Badge, Button, Details, Dialog, Input, Panel, Select } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { sentence } from '@/lib/format';

function AddQualification() {
    const [open, setOpen] = useState(false);
    const form = useForm({ qualification: '', course: '', institution: '', year_obtained: '', grade: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const save = () => form.post('/staff/qualifications', { preserveScroll: true, onSuccess: () => { form.reset(); setOpen(false); } });
    return (
        <>
            <Button size="sm" variant="ghost" icon={Plus} onClick={() => setOpen(true)}>Add</Button>
            <Dialog open={open} onClose={() => setOpen(false)} title="Add qualification" footer={<><Button variant="secondary" onClick={() => setOpen(false)}>Cancel</Button><Button onClick={save} loading={form.processing}>Save qualification</Button></>}>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Input label="Qualification" placeholder="e.g. Ph.D., M.Sc., B.Sc." value={form.data.qualification} onChange={set('qualification')} error={form.errors.qualification} required />
                    <Input label="Year obtained" type="number" value={form.data.year_obtained} onChange={set('year_obtained')} error={form.errors.year_obtained} />
                    <Input className="sm:col-span-2" label="Course of study" value={form.data.course} onChange={set('course')} error={form.errors.course} />
                    <Input className="sm:col-span-2" label="Institution" value={form.data.institution} onChange={set('institution')} error={form.errors.institution} required />
                    <Input label="Class or grade" value={form.data.grade} onChange={set('grade')} error={form.errors.grade} />
                </div>
            </Dialog>
        </>
    );
}

function AddPublication() {
    const [open, setOpen] = useState(false);
    const form = useForm({ type: 'journal', title: '', authors: '', venue: '', year: '', url: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const save = () => form.post('/staff/publications', { preserveScroll: true, onSuccess: () => { form.reset(); setOpen(false); } });
    return (
        <>
            <Button size="sm" variant="ghost" icon={Plus} onClick={() => setOpen(true)}>Add</Button>
            <Dialog size="lg" open={open} onClose={() => setOpen(false)} title="Add publication" footer={<><Button variant="secondary" onClick={() => setOpen(false)}>Cancel</Button><Button onClick={save} loading={form.processing}>Save publication</Button></>}>
                <div className="grid gap-4 sm:grid-cols-3">
                    <Select label="Type" value={form.data.type} onChange={set('type')} placeholder={false} options={['journal', 'conference', 'book', 'chapter'].map((t) => ({ value: t, label: sentence(t) }))} />
                    <Input className="sm:col-span-2" label="Title" value={form.data.title} onChange={set('title')} error={form.errors.title} required />
                    <Input className="sm:col-span-2" label="Authors" value={form.data.authors} onChange={set('authors')} placeholder="As cited, e.g. Bello, A. and Musa, K." />
                    <Input label="Year" type="number" value={form.data.year} onChange={set('year')} error={form.errors.year} />
                    <Input className="sm:col-span-2" label="Journal, conference or publisher" value={form.data.venue} onChange={set('venue')} />
                    <Input label="Link" type="url" value={form.data.url} onChange={set('url')} error={form.errors.url} />
                </div>
            </Dialog>
        </>
    );
}

export default function Profile({ record, contact, qualifications, publications }) {
    const form = useForm({ title: contact.title || '', email: contact.email || '', phone: contact.phone || '', gender: contact.gender || '', date_of_birth: contact.date_of_birth || '' });
    const pw = useForm({ current_password: '', password: '', password_confirmation: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const photo = useRef();

    return (
        <PortalLayout title="My profile">
            <div className="grid gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
                <div className="space-y-6">
                    <Panel>
                        <div className="flex flex-col items-center text-center">
                            <Avatar src={record.photo_url} initials={record.name.slice(0, 1)} size="xl" />
                            <h1 className="mt-3 text-lg font-semibold text-forest-950">{record.name}</h1>
                            <p className="text-sm text-muted">{record.staff_no}</p>
                            <input ref={photo} type="file" accept="image/jpeg,image/png" className="sr-only" onChange={(e) => e.target.files[0] && router.post('/staff/profile/photo', { photo: e.target.files[0] }, { forceFormData: true, preserveScroll: true })} />
                            <Button className="mt-3" size="sm" variant="secondary" icon={Camera} onClick={() => photo.current.click()}>Change photo</Button>
                        </div>
                        <div className="mt-5 border-t border-line pt-5">
                            <Details columns={1} items={[['Rank', record.rank], ['Cadre', record.cadre], ['Unit', record.unit], ['First appointed', record.first_appointed_on]]} />
                            <div className="mt-4 flex flex-wrap gap-1.5">{record.roles.map((r) => <Badge key={r} tone="green">{r}</Badge>)}</div>
                        </div>
                    </Panel>
                    <Panel title="Change password">
                        <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); pw.put('/staff/password', { onSuccess: () => pw.reset() }); }}>
                            <Input label="Current password" type="password" value={pw.data.current_password} onChange={(e) => pw.setData('current_password', e.target.value)} error={pw.errors.current_password} />
                            <Input label="New password" type="password" value={pw.data.password} onChange={(e) => pw.setData('password', e.target.value)} error={pw.errors.password} />
                            <Input label="Confirm new password" type="password" value={pw.data.password_confirmation} onChange={(e) => pw.setData('password_confirmation', e.target.value)} />
                            <Button type="submit" variant="secondary" loading={pw.processing}>Change password</Button>
                        </form>
                    </Panel>
                </div>

                <div className="space-y-6">
                    <Panel title="Contact details">
                        <form onSubmit={(e) => { e.preventDefault(); form.put('/staff/profile', { preserveScroll: true }); }} className="grid gap-4 sm:grid-cols-2">
                            <Input label="Title" value={form.data.title} onChange={set('title')} placeholder="Dr., Prof., Mal., Mrs." error={form.errors.title} />
                            <Select label="Sex" value={form.data.gender} onChange={set('gender')} options={[{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }]} />
                            <Input label="Email" type="email" value={form.data.email} onChange={set('email')} error={form.errors.email} required />
                            <Input label="Phone" type="tel" value={form.data.phone} onChange={set('phone')} error={form.errors.phone} />
                            <Input label="Date of birth" type="date" value={form.data.date_of_birth} onChange={set('date_of_birth')} error={form.errors.date_of_birth} />
                            <div className="flex items-end justify-end"><Button type="submit" loading={form.processing}>Save details</Button></div>
                        </form>
                    </Panel>

                    <Panel title="Qualifications" actions={<AddQualification />} padded={qualifications.length === 0}>
                        {qualifications.length === 0 ? <p className="text-sm text-muted">Add your degrees and professional certificates.</p> : (
                            <ul className="divide-y divide-line">
                                {qualifications.map((q) => (
                                    <li key={q.id} className="flex items-start gap-3 px-5 py-3 text-sm">
                                        <span className="w-12 shrink-0 font-semibold text-forest-900 tabular-nums">{q.year_obtained}</span>
                                        <span className="flex-1"><span className="font-semibold">{q.qualification}</span>{q.course && ` ${q.course}`}{q.grade && `, ${q.grade}`}<span className="block text-muted">{q.institution}</span></span>
                                        <button className="rounded p-1 text-muted hover:text-torch-600" onClick={() => confirm('Remove this qualification?') && router.delete(`/staff/qualifications/${q.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel title="Publications" actions={<AddPublication />} padded={publications.length === 0}>
                        {publications.length === 0 ? <p className="text-sm text-muted">Journal articles, conference papers and books count towards promotion.</p> : (
                            <ul className="divide-y divide-line">
                                {publications.map((p) => (
                                    <li key={p.id} className="flex items-start gap-3 px-5 py-3 text-sm">
                                        <span className="w-12 shrink-0 font-semibold text-forest-900 tabular-nums">{p.year}</span>
                                        <span className="flex-1">
                                            {p.authors && <span>{p.authors}. </span>}
                                            {p.url ? <a href={p.url} target="_blank" rel="noreferrer" className="font-semibold text-forest-800 hover:underline">{p.title}</a> : <span className="font-semibold">{p.title}</span>}
                                            {p.venue && <span className="italic">. {p.venue}</span>}
                                            <span className="ml-2"><Badge tone="grey">{sentence(p.type)}</Badge></span>
                                        </span>
                                        <button className="rounded p-1 text-muted hover:text-torch-600" onClick={() => confirm('Remove this publication?') && router.delete(`/staff/publications/${p.id}`, { preserveScroll: true })} aria-label="Remove"><Trash2 className="size-4" /></button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>
            </div>
        </PortalLayout>
    );
}
