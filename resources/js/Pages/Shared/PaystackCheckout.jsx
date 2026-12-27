import { Head } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/Components/ui';
import { money } from '@/lib/format';

function loadPaystack() {
    if (window.PaystackPop) return Promise.resolve();
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://js.paystack.co/v2/inline.js';
        script.onload = () => resolve();
        script.onerror = () => reject(new Error('Paystack could not be loaded.'));
        document.body.appendChild(script);
    });
}

function openPaystack({ publicKey, email, amount, reference, onSuccess, onCancel }) {
    const popup = new window.PaystackPop();
    if (typeof popup.newTransaction === 'function') {
        popup.newTransaction({ key: publicKey, email, amount, ref: reference, currency: 'NGN', onSuccess, onCancel });
        return;
    }
    const handler = window.PaystackPop.setup({
        key: publicKey, email, amount, ref: reference, currency: 'NGN',
        callback: onSuccess,
        onClose: onCancel,
    });
    handler.openIframe();
}

export default function PaystackCheckout({ publicKey, email, amount, reference, label, callbackUrl, returnUrl }) {
    const started = useRef(false);
    const [error, setError] = useState('');

    const start = () => {
        setError('');
        loadPaystack()
            .then(() => openPaystack({
                publicKey, email, amount, reference,
                onSuccess: (transaction) => {
                    const ref = transaction?.reference || reference;
                    window.location.href = `${callbackUrl}?reference=${encodeURIComponent(ref)}`;
                },
                onCancel: () => { window.location.href = returnUrl; },
            }))
            .catch(() => setError('Paystack could not be opened. Check your connection and try again.'));
    };

    useEffect(() => {
        if (started.current) return;
        started.current = true;
        start();
    }, []);

    return (
        <>
            <Head title="Paystack" />
            <div className="flex min-h-screen items-center justify-center bg-paper p-4">
                <div className="w-full max-w-sm rounded-lg border border-line bg-white p-6 shadow-sm">
                    <p className="text-xs font-semibold tracking-wide text-forest-800 uppercase">Paystack</p>
                    <p className="mt-3 text-sm text-muted">{label}</p>
                    <p className="font-serif text-3xl font-semibold text-forest-950 tabular-nums">{money(amount / 100)}</p>
                    <p className="mt-1 text-xs text-muted">Reference {reference}</p>
                    <p className="mt-4 text-sm">The Paystack window opens over this page. After you pay, you return to your portal.</p>
                    {error && <p className="mt-3 text-sm text-torch-700">{error}</p>}
                    <div className="mt-5 grid gap-2">
                        <Button onClick={start}>Open Paystack again</Button>
                        <Button variant="ghost" href={returnUrl}>Back</Button>
                    </div>
                </div>
            </div>
        </>
    );
}
