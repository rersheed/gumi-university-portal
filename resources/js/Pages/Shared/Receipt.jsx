import PrintLayout from '@/Layouts/PrintLayout';
import { money } from '@/lib/format';

export default function Receipt({ invoice, payer, backUrl, verifyUrl }) {
    return (
        <PrintLayout title="Payment receipt" docTitle="Payment receipt" backHref={backUrl} verifyUrl={verifyUrl}>
            <dl className="grid grid-cols-[9rem_1fr] gap-y-1.5 text-sm">
                <dt className="text-muted">Receipt number</dt><dd className="font-semibold">{invoice.reference}</dd>
                <dt className="text-muted">Paid by</dt><dd className="font-semibold">{payer.name}</dd>
                <dt className="text-muted">{payer.identifier?.startsWith('APP') ? 'Application no.' : 'Matric number'}</dt><dd>{payer.identifier}</dd>
                {payer.programme && <><dt className="text-muted">Programme</dt><dd>{payer.programme}</dd></>}
                <dt className="text-muted">Session</dt><dd>{invoice.session?.name}</dd>
                <dt className="text-muted">Payment for</dt><dd>{invoice.purpose_label}</dd>
                <dt className="text-muted">{invoice.status === 'paid' ? 'Date paid' : 'Last payment'}</dt><dd>{new Date(invoice.paid_at).toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'short' })}</dd>
                <dt className="text-muted">Channel</dt><dd className="capitalize">{invoice.gateway} {invoice.gateway_reference && `(${invoice.gateway_reference})`}</dd>
            </dl>
            <table className="ledger mt-8">
                <thead><tr><th>Item</th><th className="num">Amount</th></tr></thead>
                <tbody>{invoice.items.map((i) => <tr key={i.id}><td>{i.description}</td><td className="num">{money(i.amount)}</td></tr>)}</tbody>
                <tfoot>
                    <tr><td className="border-t-2 border-forest-800 font-semibold">Total billed</td><td className="num border-t-2 border-forest-800 font-semibold">{money(invoice.amount)}</td></tr>
                    <tr><td className="font-semibold">Total paid</td><td className="num font-serif text-lg font-semibold">{money(invoice.amount_paid)}</td></tr>
                    {invoice.balance > 0 && <tr><td className="font-semibold text-torch-700">Balance outstanding</td><td className="num font-semibold text-torch-700">{money(invoice.balance)}</td></tr>}
                </tfoot>
            </table>
            {invoice.payments?.length > 0 && (
                <>
                    <h2 className="mt-8 mb-2 text-sm font-semibold text-forest-900">Payments received</h2>
                    <table className="ledger text-[13px]">
                        <thead><tr><th>Date</th><th>Channel</th><th>Reference</th><th className="num">Amount</th></tr></thead>
                        <tbody>{invoice.payments.map((p) => <tr key={p.id}><td>{new Date(p.paid_at).toLocaleDateString('en-GB', { dateStyle: 'medium' })}</td><td className="capitalize">{p.kind === 'waiver' ? 'Waiver' : p.channel}</td><td>{p.reference || '—'}</td><td className="num">{money(p.amount)}</td></tr>)}</tbody>
                    </table>
                </>
            )}
            <p className="mt-10 text-xs text-muted">Keep this receipt. The Bursary can confirm it using the receipt number above.</p>
        </PrintLayout>
    );
}
