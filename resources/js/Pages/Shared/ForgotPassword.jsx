import { Link, useForm } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import { Button, Input } from '@/Components/ui';
import AuthLayout from '@/Layouts/AuthLayout';

/** Student and staff portals: email a one-time link to set a new password. */
export default function ForgotPassword({ portal, loginLabel, office, status }) {
    const form = useForm({ login: '' });
    const portalName = portal === 'staff' ? 'Staff portal' : 'Student portal';

    const submit = (e) => {
        e.preventDefault();
        form.post(`/${portal}/forgot-password`);
    };

    return (
        <AuthLayout title="Forgotten password" portalName={portalName} intro="We will email a link to the address on your record. Open it to choose a new password.">
            <form onSubmit={submit} className="space-y-5" noValidate>
                <div>
                    <h2 className="text-2xl font-semibold text-forest-950">Forgotten your password?</h2>
                    <p className="mt-1 text-sm text-muted">
                        {portal === 'student'
                            ? 'Also use this the first time you sign in after your records moved from the old portal.'
                            : 'Also use this to set your first password after your record moved from the old portal.'}
                    </p>
                </div>
                {status && <p role="status" className="rounded-md bg-forest-50 px-4 py-3 text-sm text-forest-900">{status}</p>}
                <Input label={loginLabel} value={form.data.login} onChange={(e) => form.setData('login', e.target.value)} error={form.errors.login} autoComplete="username" autoFocus required />
                <Button type="submit" size="lg" className="w-full" loading={form.processing} icon={Mail}>Email me a link</Button>
                <p className="border-t border-line pt-5 text-sm text-muted">No email address on your record, or no access to it? Visit {office} with your ID card.</p>
                <p className="text-center text-sm">
                    <Link href={`/${portal}/login`} className="font-medium text-forest-800 hover:underline">Back to sign in</Link>
                </p>
            </form>
        </AuthLayout>
    );
}
