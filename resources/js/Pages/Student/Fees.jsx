import { Link, useForm } from '@inertiajs/react';
import { CreditCard, ShieldCheck } from 'lucide-react';
import { Alert, Badge, Button, EmptyState, PageHeader, Panel, Table } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money, sentence } from '@/lib/format';

export default function Fees({ session, paid, canPay, breakdown, summary, installments, invoices, payWith = 'paypro', testing = false }) {
    const pay = useForm({ plan: 'full' });
    const partPaid = summary.status === 'part_paid';
    const go = (plan) => { pay.transform(() => ({ plan })); pay.post('/student/fees/pay'); };

    return (
        <PortalLayout title="School fees">
            <PageHeader title="School fees" description={`Fees for the ${session} session are worked out from your programme, level and residency.`} />
            {!canPay && !paid && <Alert tone="red" className="mb-5">Your student record is not active, so you cannot pay fees. Contact the Registry or ICT unit.</Alert>}

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
                <Panel title={`${session} session`} padded={false} actions={summary.reference && <span className="font-mono text-xs text-muted">{summary.reference}</span>}>
                    {paid ? (
                        <div className="flex items-center gap-4 p-5">
                            <ShieldCheck className="size-10 text-forest-700" aria-hidden />
                            <div>
                                <p className="font-semibold text-forest-950">Your school fees for {session} are paid.</p>
                                <p className="text-sm text-muted">Course registration is unlocked. Your receipt is in the payment history.</p>
                            </div>
                        </div>
                    ) : breakdown.length === 0 ? (
                        <div className="p-5"><EmptyState title="Fees not set yet">The Bursary has not published fees for your programme and level. Check back soon.</EmptyState></div>
                    ) : (
                        <>
                            <div className="px-5">
                                <Table>
                                    <thead><tr><th>Item</th><th className="num">Amount</th></tr></thead>
                                    <tbody>{breakdown.map((i, k) => <tr key={k}><td>{i.description}</td><td className="num">{money(i.amount)}</td></tr>)}</tbody>
                                    <tfoot>
                                        <tr><td className="border-t-2 border-forest-800 font-semibold">Total</td><td className="num border-t-2 border-forest-800 font-serif text-lg font-semibold">{money(summary.total)}</td></tr>
                                        {summary.paid > 0 && (
                                            <>
                                                <tr><td className="text-muted">Paid so far</td><td className="num text-forest-800">{money(summary.paid)}</td></tr>
                                                <tr><td className="font-semibold">Balance</td><td className="num font-semibold">{money(summary.balance)}</td></tr>
                                            </>
                                        )}
                                    </tfoot>
                                </Table>
                            </div>
                            {canPay && (
                                <div className="space-y-3 border-t border-line bg-paper px-5 py-4">
                                    {partPaid && <p className="text-sm">Your first semester is paid. Pay the balance before second semester registration.</p>}
                                    <div className="flex flex-wrap items-center justify-end gap-2">
                                        {installments.length > 0 && !partPaid && (
                                            <Button variant="secondary" size="lg" icon={CreditCard} loading={pay.processing} onClick={() => go('installment')}>
                                                Pay first semester {money(installments[0].amount)}
                                            </Button>
                                        )}
                                        <Button variant="gold" size="lg" icon={CreditCard} loading={pay.processing} onClick={() => go('full')}>
                                            {partPaid ? 'Pay balance' : 'Pay'} {money(summary.balance)}
                                        </Button>
                                    </div>
                                    <p className="text-right text-xs text-muted">
                                        {payWith === 'paystack'
                                            ? 'Paystack opens on this page. When the payment finishes, you come back here.'
                                            : 'This tuition is paid on PayPro.'}
                                        {testing && ' This test site approves the payment here instead.'}
                                    </p>
                                </div>
                            )}
                        </>
                    )}
                </Panel>

                <Panel title="Payment history" padded={invoices.length === 0}>
                    {invoices.length === 0 ? <p className="text-sm text-muted">No payments yet.</p> : (
                        <ul className="divide-y divide-line">
                            {invoices.map((i) => (
                                <li key={i.reference} className="px-5 py-3 text-sm">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-medium">{i.purpose}, {i.session}</span>
                                        <Badge status={i.status}>{sentence(i.status)}</Badge>
                                    </div>
                                    <div className="mt-0.5 flex items-center justify-between text-xs text-muted">
                                        <span>{money(i.amount_paid)} of {money(i.amount)}{i.paid_at && `, last paid ${i.paid_at}`}</span>
                                        {['paid', 'part_paid'].includes(i.status) && <Link href={`/pay/${i.reference}/receipt`} className="font-semibold text-forest-800 hover:underline">Receipt</Link>}
                                    </div>
                                    {i.payments.length > 1 && (
                                        <ul className="mt-1.5 space-y-0.5 border-l-2 border-line pl-3 text-xs text-muted">
                                            {i.payments.map((p, k) => <li key={k}>{p.date}: {money(p.amount)} {p.kind === 'waiver' ? '(waiver)' : `via ${p.channel}`}</li>)}
                                        </ul>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </PortalLayout>
    );
}
