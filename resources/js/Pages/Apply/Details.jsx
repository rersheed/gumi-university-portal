import { useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { Alert, Button, Input, Panel, Select, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import Steps from './Steps';

export default function Details({ applicant, states, countries = [], programmes, nameLocked = true, guardian = 'off' }) {
    const form = useForm({
        gender: applicant.gender || '', date_of_birth: applicant.date_of_birth || '', phone: applicant.phone || '',
        nationality: applicant.nationality || 'Nigeria', country_of_residence: applicant.country_of_residence || 'Nigeria',
        state_id: applicant.state_id || '', lga_id: applicant.lga_id || '', address: applicant.address || '',
        programme_id: applicant.programme_id || '', jamb_score: applicant.jamb_score ?? '',
        ...(nameLocked ? {} : { surname: applicant.surname || '', first_name: applicant.first_name || '', other_names: applicant.other_names || '' }),
        nok_name: applicant.nok_name || '', nok_relationship: applicant.nok_relationship || '', nok_phone: applicant.nok_phone || '', nok_address: applicant.nok_address || '',
        ...(guardian === 'off' ? {} : {
            guardian_name: applicant.guardian_name || '', guardian_relationship: applicant.guardian_relationship || '', guardian_occupation: applicant.guardian_occupation || '',
            guardian_phone: applicant.guardian_phone || '', guardian_email: applicant.guardian_email || '', guardian_address: applicant.guardian_address || '',
        }),
    });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const [lgas, setLgas] = useState([]);
    const locked = applicant.status !== 'draft';
    const nigerian = form.data.nationality === 'Nigeria';
    const countryOptions = useMemo(() => countries.map((c) => ({ value: c, label: c })), [countries]);

    useEffect(() => {
        if (!form.data.state_id) return setLgas([]);
        fetch(`/lookups/lgas/${form.data.state_id}`).then((r) => r.json()).then(setLgas).catch(() => setLgas([]));
    }, [form.data.state_id]);

    // Group programmes by faculty for an easier choice.
    const programmeOptions = useMemo(() => programmes.map((p) => ({ value: p.id, label: `${p.name} (${p.faculty})` })), [programmes]);

    return (
        <PortalLayout title="Personal details">
            <Steps current="/apply/details" />
            {locked && <Alert className="mb-5">Your application has been submitted, so these details can no longer be changed.</Alert>}
            <form onSubmit={(e) => { e.preventDefault(); form.put('/apply/details'); }} noValidate>
                <fieldset disabled={locked} className="space-y-6">
                    <Panel title="About you">
                        <div className="grid gap-4 sm:grid-cols-3">
                            {nameLocked ? (
                                <>
                                    <Input label="Surname" value={applicant.surname || ''} readOnly disabled />
                                    <Input label="First name" value={applicant.first_name || ''} readOnly disabled />
                                    <Input label="Other names" value={applicant.other_names || ''} readOnly disabled />
                                    <p className="-mt-2 text-xs text-muted sm:col-span-3">Your name was fixed when you created your account. To correct it, contact the admissions office.</p>
                                </>
                            ) : (
                                <>
                                    <Input label="Surname" value={form.data.surname} onChange={set('surname')} error={form.errors.surname} required />
                                    <Input label="First name" value={form.data.first_name} onChange={set('first_name')} error={form.errors.first_name} required />
                                    <Input label="Other names" value={form.data.other_names} onChange={set('other_names')} error={form.errors.other_names} />
                                </>
                            )}
                            <Select label="Sex" value={form.data.gender} onChange={set('gender')} error={form.errors.gender} options={[{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }]} required />
                            <Input label="Date of birth" type="date" value={form.data.date_of_birth} onChange={set('date_of_birth')} error={form.errors.date_of_birth} required />
                            <Input label="Phone number" type="tel" value={form.data.phone} onChange={set('phone')} error={form.errors.phone} required />
                            <Select
                                label="Nationality"
                                value={form.data.nationality}
                                onChange={(e) => form.setData({ ...form.data, nationality: e.target.value, ...(e.target.value === 'Nigeria' ? {} : { state_id: '', lga_id: '' }) })}
                                error={form.errors.nationality}
                                options={countryOptions}
                                required
                            />
                            <Select label="Country of residence" value={form.data.country_of_residence} onChange={set('country_of_residence')} error={form.errors.country_of_residence} options={countryOptions} hint="Where you live now" required />
                            {nigerian && <Select
                                label="State of origin"
                                value={form.data.state_id}
                                onChange={(e) => form.setData({ ...form.data, state_id: e.target.value, lga_id: '' })}
                                error={form.errors.state_id}
                                options={states.map((s) => ({ value: s.id, label: s.name }))}
                                required
                            />}
                            {nigerian && <Select label="Local government area" value={form.data.lga_id} onChange={set('lga_id')} error={form.errors.lga_id} options={lgas.map((l) => ({ value: l.id, label: l.name }))} placeholder={form.data.state_id ? 'Select…' : 'Choose a state first'} required />}
                        </div>
                        <Textarea className="mt-4" label="Contact address" value={form.data.address} onChange={set('address')} error={form.errors.address} rows={2} required />
                    </Panel>

                    <Panel title="Next of kin" description="Someone we can contact in an emergency.">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Input label="Full name" value={form.data.nok_name} onChange={set('nok_name')} error={form.errors.nok_name} required />
                            <Input label="Relationship" value={form.data.nok_relationship} onChange={set('nok_relationship')} error={form.errors.nok_relationship} placeholder="e.g. Spouse, Brother" required />
                            <Input label="Phone number" type="tel" value={form.data.nok_phone} onChange={set('nok_phone')} error={form.errors.nok_phone} required />
                        </div>
                        <Textarea className="mt-4" label="Address" value={form.data.nok_address} onChange={set('nok_address')} error={form.errors.nok_address} rows={2} required />
                    </Panel>

                    {guardian !== 'off' && (
                        <Panel title={`Parent or guardian${guardian === 'optional' ? ' (optional)' : ''}`}>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <Input label="Full name" value={form.data.guardian_name} onChange={set('guardian_name')} error={form.errors.guardian_name} required={guardian === 'required'} />
                                <Input label="Relationship" value={form.data.guardian_relationship} onChange={set('guardian_relationship')} error={form.errors.guardian_relationship} placeholder="e.g. Father, Mother, Uncle" required={guardian === 'required'} />
                                <Input label="Occupation" value={form.data.guardian_occupation} onChange={set('guardian_occupation')} error={form.errors.guardian_occupation} />
                                <Input label="Phone number" type="tel" value={form.data.guardian_phone} onChange={set('guardian_phone')} error={form.errors.guardian_phone} required={guardian === 'required'} />
                                <Input className="sm:col-span-2" label="Email" type="email" value={form.data.guardian_email} onChange={set('guardian_email')} error={form.errors.guardian_email} />
                            </div>
                            <Textarea className="mt-4" label="Address" value={form.data.guardian_address} onChange={set('guardian_address')} error={form.errors.guardian_address} rows={2} required={guardian === 'required'} />
                        </Panel>
                    )}

                    <Panel title="Programme">
                        <div className="grid gap-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                            <Select label="Programme you are applying for" value={form.data.programme_id} onChange={set('programme_id')} error={form.errors.programme_id} options={programmeOptions} required />
                            {applicant.entry_mode === 'UTME' && (
                                <Input label="JAMB score" type="number" min="0" max="400" value={form.data.jamb_score} onChange={set('jamb_score')} error={form.errors.jamb_score} hint={`JAMB number ${applicant.jamb_no}`} required />
                            )}
                        </div>
                    </Panel>

                    {!locked && (
                        <div className="flex justify-end">
                            <Button type="submit" size="lg" loading={form.processing}>Save and continue</Button>
                        </div>
                    )}
                </fieldset>
            </form>
        </PortalLayout>
    );
}
