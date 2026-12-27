import { Link, useForm } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { Button, Checkbox, Input } from './ui';

export default function LoginForm({ action, heading, loginLabel, loginHint, footer, forgotHref }) {
    const form = useForm({ login: '', password: '', remember: false });

    const submit = (e) => {
        e.preventDefault();
        form.post(action + window.location.search, { onFinish: () => form.reset('password') });
    };

    return (
        <form onSubmit={submit} className="space-y-5" noValidate>
            <div>
                <h2 className="text-2xl font-semibold text-forest-950">{heading}</h2>
                <p className="mt-1 text-sm text-muted">Sign in to continue.</p>
            </div>
            <Input
                label={loginLabel}
                hint={loginHint}
                value={form.data.login}
                onChange={(e) => form.setData('login', e.target.value)}
                error={form.errors.login}
                autoComplete="username"
                autoFocus
                required
            />
            <Input
                label="Password"
                type="password"
                value={form.data.password}
                onChange={(e) => form.setData('password', e.target.value)}
                error={form.errors.password}
                autoComplete="current-password"
                required
            />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <Checkbox label="Keep me signed in on this device" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                {forgotHref && <Link href={forgotHref} className="text-sm font-medium text-forest-800 hover:underline">Forgotten your password?</Link>}
            </div>
            <Button type="submit" size="lg" className="w-full" loading={form.processing} icon={Lock}>
                Sign in
            </Button>
            {footer && <div className="border-t border-line pt-5 text-sm text-muted">{footer}</div>}
            <p className="text-center text-xs text-muted">
                <Link href="/" className="hover:text-forest-800">Back to all portals</Link>
            </p>
        </form>
    );
}
