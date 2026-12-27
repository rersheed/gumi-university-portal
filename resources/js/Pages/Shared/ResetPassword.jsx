import { Link, useForm } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { Button, Input } from '@/Components/ui';
import AuthLayout from '@/Layouts/AuthLayout';

/** Opened from the emailed link: choose a new password. */
export default function ResetPassword({ portal, token, email }) {
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    const submit = (e) => {
        e.preventDefault();
        form.post(`/${portal}/reset-password`, { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <AuthLayout title="Set a new password" portalName={portal === 'staff' ? 'Staff portal' : 'Student portal'}>
            <form onSubmit={submit} className="space-y-5" noValidate>
                <div>
                    <h2 className="text-2xl font-semibold text-forest-950">Set a new password</h2>
                    <p className="mt-1 text-sm text-muted">For {email}. Use at least 8 characters.</p>
                </div>
                <Input label="New password" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password || form.errors.email} autoComplete="new-password" autoFocus required />
                <Input label="Type it again" type="password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} autoComplete="new-password" required />
                <Button type="submit" size="lg" className="w-full" loading={form.processing} icon={KeyRound}>Save password</Button>
                <p className="text-center text-sm">
                    <Link href={`/${portal}/forgot-password`} className="font-medium text-forest-800 hover:underline">Link expired? Ask for a new one</Link>
                </p>
            </form>
        </AuthLayout>
    );
}
