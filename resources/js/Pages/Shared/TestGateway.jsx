import { Head, useForm } from '@inertiajs/react';
import { Alert, Button } from '@/Components/ui';
import { money } from '@/lib/format';

/** Stand-in for Remita/Paystack while testing locally (PAYMENT_GATEWAY=fake). */
export default function TestGateway({ invoice }) {
    const form = useForm({});
    return (
        <>
            <Head title="Test payment" />
            <div className="flex min-h-screen items-center justify-center bg-[#eef1f4] p-4">
                <div className="w-full max-w-sm rounded-xl bg-white p-6 shadow-lg">
                    <p className="text-xs font-semibold text-[#5b6b80]">Test payment gateway</p>
                    <p className="mt-4 text-sm text-[#5b6b80]">{invoice.purpose_label}</p>
                    <p className="text-3xl font-bold text-[#12263a] tabular-nums">{money(invoice.amount)}</p>
                    <p className="mt-1 text-xs text-[#5b6b80]">Reference {invoice.reference}</p>
                    <Alert className="mt-5">No money moves here. This page only exists while the app runs with the test gateway.</Alert>
                    <div className="mt-5 grid gap-2">
                        <Button size="lg" loading={form.processing} onClick={() => form.post(`/payments/test-gateway/${invoice.reference}`)}>Approve payment</Button>
                        <Button variant="ghost" onClick={() => window.history.back()}>Cancel</Button>
                    </div>
                </div>
            </div>
        </>
    );
}
