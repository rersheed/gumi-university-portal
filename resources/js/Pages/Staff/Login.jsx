import LoginForm from '@/Components/LoginForm';
import AuthLayout from '@/Layouts/AuthLayout';

export default function Login() {
    const toExams = typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('to') === 'exams';

    return (
        <AuthLayout
            title="Staff sign in"
            portalName={toExams ? 'Examinations' : 'Staff portal'}
            intro={
                toExams
                    ? 'Enter and upload scores, approve result sheets, and produce broadsheets and transcripts.'
                    : 'Your records, leave and the administrative work your role covers: admissions, students, fees and setup.'
            }
        >
            <LoginForm
                action="/staff/login"
                forgotHref="/staff/forgot-password"
                heading="Staff sign in"
                loginLabel="Staff number or email"
                loginHint="For example SP/1011 (senior staff) or JP/1234 (junior staff)"
                footer="No email address on your record? Ask Human Resources or the ICT unit to reset your password."
            />
        </AuthLayout>
    );
}
