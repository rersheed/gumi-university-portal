import { Head } from '@inertiajs/react';
import { Button } from '@/Components/ui';
import { money } from '@/lib/format';

export default function PayPro({ reference, amount, label, checkoutUrl, returnUrl }) {
    return (
        <>
            <Head title="PayPro" />
            <div className="flex min-h-screen items-center justify-center bg-paper p-4">
                <div className="w-full max-w-sm rounded-lg border border-line bg-white p-6 shadow-sm">
                    <p className="text-xs font-semibold tracking-wide text-forest-800 uppercase">PayPro</p>
                    <p className="mt-3 text-sm text-muted">{label}</p>
                    <p className="font-serif text-3xl font-semibold text-forest-950 tabular-nums">{money(amount)}</p>
                    <p className="mt-1 text-xs text-muted">Reference {reference}</p>
                    <p className="mt-4 text-sm">Regular tuition is paid on PayPro. Quote this reference when you pay.</p>
                    <div className="mt-5 grid gap-2">
                        {checkoutUrl ? (
                            <Button as="a" href={checkoutUrl}>Continue on Pay Pro</Button>
                        ) : (
                            <p className="text-sm text-muted">The bursary has not connected the Pay Pro checkout yet. Keep this reference and pay through Pay Pro when it is available.</p>
                        )}
                        <Button variant="ghost" href={returnUrl}>Back to my page</Button>
                    </div>
                </div>
            </div>
        </>
    );
}
