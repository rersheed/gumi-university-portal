import { Link, useForm } from '@inertiajs/react';
import clsx from 'clsx';
import { Alert, Button, Input } from '@/Components/ui';
import AuthLayout from '@/Layouts/AuthLayout';

export default function Register({ sessionName, schools = [], school }) {
    const initial = schools.find((s) => s.slug === school) || schools.find((s) => s.open) || schools[0];
    const form = useForm({
        school: initial?.slug || '',
        entry_mode: initial?.modes?.[0]?.value || 'UTME',
        jamb_no: '', surname: '', first_name: '', other_names: '',
        email: '', phone: '', password: '', password_confirmation: '',
    });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const selected = schools.find((s) => s.slug === form.data.school) || initial;
    const modes = selected?.modes || [];
    const needsJamb = ['UTME', 'DE'].includes(form.data.entry_mode);

    const chooseSchool = (slug) => {
        const next = schools.find((s) => s.slug === slug);
        form.setData({ ...form.data, school: slug, entry_mode: next?.modes?.[0]?.value || 'UTME' });
    };

    return (
        <AuthLayout
            title="Start an application"
            portalName="Admissions"
            intro={sessionName ? `Applications for the ${sessionName} session. Choose your school, create an account, then pay the application fee and complete the form.` : undefined}
        >
            <h2 className="text-2xl font-semibold text-forest-950">Start an application</h2>
            <p className="mt-1 text-sm text-muted">
                Already started?{' '}
                <Link href="/apply/login" className="font-semibold text-forest-800 hover:underline">Sign in</Link>
            </p>

            {schools.length > 0 && (
                <fieldset className="mt-6">
                    <legend className="mb-2 text-sm font-medium">Which form?</legend>
                    <div className="grid gap-2">
                        {schools.map((s) => (
                            <label key={s.slug} className={clsx('cursor-pointer rounded-md border px-3 py-2.5 text-sm', form.data.school === s.slug ? 'border-forest-700 bg-forest-50 ring-1 ring-forest-700' : 'border-line bg-white hover:border-forest-600')}>
                                <input type="radio" className="sr-only" name="school" value={s.slug} checked={form.data.school === s.slug} onChange={() => chooseSchool(s.slug)} />
                                <span className="flex items-center justify-between gap-3">
                                    <span className="font-semibold text-forest-950">{s.within ? `${s.within} — ${s.name}` : s.name}</span>
                                    <span className={clsx('text-xs font-semibold', s.open ? 'text-forest-800' : 'text-muted')}>{s.open ? 'Open' : 'Closed'}</span>
                                </span>
                            </label>
                        ))}
                    </div>
                </fieldset>
            )}

            {selected?.open && selected.programmes?.length > 0 && (
                <p className="mt-4 text-sm leading-relaxed text-muted">
                    Programmes accepting applicants: {selected.programmes.map((programme) => programme.name).join(', ')}.{' '}
                    <Link href={`/apply/schools/${selected.slug}`} className="font-semibold text-forest-800 hover:underline">See the full list</Link>
                </p>
            )}

            {schools.length === 0 ? (
                <Alert tone="gold" className="mt-6" title="Applications are closed">
                    No application form is open{sessionName ? ` for the ${sessionName} session` : ''} at the moment. Please check back later.
                </Alert>
            ) : selected && !selected.open ? (
                <Alert tone="gold" className="mt-6" title="This form is closed">
                    {selected.name} is not accepting applications for {sessionName || 'this session'}.{' '}
                    <Link href="/apply/schools" className="font-semibold underline">See the other forms</Link>
                </Alert>
            ) : (
                <form onSubmit={(e) => { e.preventDefault(); form.post('/apply/register'); }} className="mt-6 space-y-5" noValidate>
                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">How are you applying?</legend>
                        <div className={clsx('grid gap-2', modes.length > 1 ? 'sm:grid-cols-2' : '')}>
                            {modes.map((m) => (
                                <label
                                    key={m.value}
                                    className={clsx(
                                        'cursor-pointer rounded-md border px-3 py-2.5 text-sm',
                                        form.data.entry_mode === m.value ? 'border-forest-700 bg-forest-50 ring-1 ring-forest-700' : 'border-line bg-white hover:border-forest-600',
                                    )}
                                >
                                    <input type="radio" className="sr-only" name="entry_mode" value={m.value} checked={form.data.entry_mode === m.value} onChange={set('entry_mode')} />
                                    <span className="block font-semibold text-forest-950">{m.label}</span>
                                    <span className="text-xs text-muted">{m.note}</span>
                                </label>
                            ))}
                        </div>
                    </fieldset>

                    {needsJamb && (
                        <Input label="JAMB registration number" value={form.data.jamb_no} onChange={set('jamb_no')} error={form.errors.jamb_no} placeholder="e.g. 20251234567AB" required />
                    )}
                    <Alert tone="gold" title="Enter your name exactly as it appears on your certificates">
                        Your name cannot be changed after you create your account. If it is wrong, only the admissions office can correct it.
                    </Alert>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Input label="Surname" value={form.data.surname} onChange={set('surname')} error={form.errors.surname} autoComplete="family-name" required />
                        <Input label="First name" value={form.data.first_name} onChange={set('first_name')} error={form.errors.first_name} autoComplete="given-name" required />
                    </div>
                    <Input label="Other names" value={form.data.other_names} onChange={set('other_names')} error={form.errors.other_names} />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Input label="Email" type="email" value={form.data.email} onChange={set('email')} error={form.errors.email} autoComplete="email" required />
                        <Input label="Phone number" type="tel" value={form.data.phone} onChange={set('phone')} error={form.errors.phone} placeholder="08031234567" autoComplete="tel" required />
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Input label="Password" type="password" value={form.data.password} onChange={set('password')} error={form.errors.password} hint="At least 8 characters, with letters and numbers" autoComplete="new-password" required />
                        <Input label="Confirm password" type="password" value={form.data.password_confirmation} onChange={set('password_confirmation')} autoComplete="new-password" required />
                    </div>
                    <p className="text-xs text-muted">
                        Keep this password. If you are admitted, it also becomes your Student portal password.
                    </p>
                    <Button type="submit" size="lg" className="w-full" loading={form.processing}>Create account</Button>
                </form>
            )}
        </AuthLayout>
    );
}
