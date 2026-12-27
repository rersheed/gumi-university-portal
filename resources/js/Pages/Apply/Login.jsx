import { Link } from '@inertiajs/react';
import LoginForm from '@/Components/LoginForm';
import AuthLayout from '@/Layouts/AuthLayout';

export default function Login() {
    return (
        <AuthLayout
            title="Admissions sign in"
            portalName="Admissions"
            intro="Apply for a first degree, follow your screening, and accept your offer of admission."
        >
            <LoginForm
                action="/apply/login"
                heading="Continue your application"
                loginLabel="Email or application number"
                footer={
                    <>
                        New applicant?{' '}
                        <Link href="/apply/schools" className="font-semibold text-forest-800 hover:underline">
                            See which forms are open
                        </Link>
                    </>
                }
            />
        </AuthLayout>
    );
}
