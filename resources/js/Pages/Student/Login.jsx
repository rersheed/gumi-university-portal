import { usePage } from '@inertiajs/react';
import LoginForm from '@/Components/LoginForm';
import AuthLayout from '@/Layouts/AuthLayout';

export default function Login() {
    const { university } = usePage().props;
    return (
        <AuthLayout
            title="Student sign in"
            portalName="Student portal"
            intro="Pay school fees, register your courses, print your examination card and check your results. "
        >
            <LoginForm
                action="/student/login"
                forgotHref="/student/forgot-password"
                heading="Student sign in"
                loginLabel="Matric number, application number or email"
                loginHint={`For example ${university.matric_example}`}
                footer="Just accepted your admission? Sign in with your application number (or email) and the same password, then pay your school fees to receive your matric number."
            />
        </AuthLayout>
    );
}
