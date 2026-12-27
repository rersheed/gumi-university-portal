import { router, useForm } from '@inertiajs/react';
import { Ban, Banknote, HandCoins, Plus } from 'lucide-react';
import { Fragment, useState } from 'react';
import { Badge, Button, Dialog, EmptyState, Input, PageHeader, Pagination, Panel, SearchBox, Select, Stat, Table, Textarea } from '@/Components/ui';
import PortalLayout from '@/Layouts/PortalLayout';
import { money, sentence } from '@/lib/format';

/** "Commit Payment Transactions", "Commit PG Part Payment" and "Commit Waiver Transactions". */
function RecordDialog({ invoice, kind, onClose }) {
    const form = useForm({ kind, amount: invoice.balance, channel: 'bank', reference: '', paid_at: new Date().toISOString().slice(0, 10), note: '' });
    const set = (k) => (e) => form.setData(k, e.target.value);
    const waiver = kind === 'waiver';
    return (
        <Dialog open onClose={onClose} title={waiver ? 'Grant a waiver' : 'Commit a payment'}
            footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post(`/staff/payments/${invoice.id}/record`, { preserveScroll: true, onSuccess: onClose })}>{waiver ? 'Grant waiver' : 'Commit payment'}</Button></>}>
            <p className="mb-4 text-sm"><strong>{invoice.payer}</strong> ({invoice.identifier}), {invoice.purpose}. Billed {money(invoice.amount)}, paid {money(invoice.amount_paid)}, balance <strong>{money(invoice.balance)}</strong>.</p>
            <div className="grid gap-4 sm:grid-cols-2">
                <Input label={waiver ? 'Amount waived (₦)' : 'Amount paid (₦)'} type="number" min="1" max={invoice.balance} value={form.data.amount} onChange={set('amount')} error={form.errors.amount} hint={waiver ? 'Enter the full balance for a full waiver.' : 'Enter part of the balance for a part payment.'} />
                {!waiver && <Select label="Paid through" value={form.data.channel} onChange={set('channel')} placeholder={false} options={[['bank', 'Bank teller'], ['remita', 'Remita (RRR)'], ['transfer', 'Bank transfer'], ['pos', 'POS'], ['other', 'Other']].map(([v, l]) => ({ value: v, label: l }))} />}
                {!waiver && <Input label="Teller, RRR or transfer reference" value={form.data.reference} onChange={set('reference')} error={form.errors.reference} required />}
                {!waiver && <Input label="Date paid" type="date" value={form.data.paid_at} onChange={set('paid_at')} error={form.errors.paid_at} />}
                <Textarea className="sm:col-span-2" label={waiver ? 'Approved by and reason' : 'Note (optional)'} value={form.data.note} onChange={set('note')} error={form.errors.note} hint={waiver ? 'e.g. Staff child waiver approved by the Bursar, memo BUR/2025/112.' : undefined} />
            </div>
        </Dialog>
    );
}

function NewInvoice({ onClose, sessions }) {
    const form = useForm({ matric_no: '', session_id: sessions[0]?.id || '', purpose: 'school_fees' });
    return (
        <Dialog open onClose={onClose} title="Raise an invoice for a student" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button loading={form.processing} onClick={() => form.post('/staff/payments/invoices', { onSuccess: onClose })}>Raise invoice</Button></>}>
            <p className="mb-4 text-sm text-muted">Use this when a student paid at the bank before generating an invoice. The amount comes from the fee rules; then commit the payment against it.</p>
            <div className="grid gap-4 sm:grid-cols-2">
                <Input className="sm:col-span-2" label="Matric number" value={form.data.matric_no} onChange={(e) => form.setData('matric_no', e.target.value)} error={form.errors.matric_no} required />
                <Select label="Session" value={form.data.session_id} onChange={(e) => form.setData('session_id', e.target.value)} placeholder={false} options={sessions.map((s) => ({ value: s.id, label: s.name }))} />
                <Select label="For" value={form.data.purpose} onChange={(e) => form.setData('purpose', e.target.value)} placeholder={false} options={[{ value: 'school_fees', label: 'School fees' }, { value: 'verification', label: 'Result verification' }]} />
            </div>
        </Dialog>
    );
}

export default function Payments({ invoices, totals, filters, session, purposes = {}, sessions = [] }) {
    const go = (patch) => router.get('/staff/payments', { ...filters, ...patch }, { preserveState: true, replace: true });
    const grand = totals.reduce((s, t) => s + t.total, 0);
    const [dialog, setDialog] = useState(null);
    const [expanded, setExpanded] = useState(null);

    const cancel = (i) => {
        const reason = prompt(`Cancel invoice ${i.reference}? Give a reason:`);
        if (reason) router.post(`/staff/payments/${i.id}/cancel`, { reason }, { preserveScroll: true });
    };

    return (
        <PortalLayout title="Payments">
            <PageHeader title={`Payments, ${session}`} description="Online payments arrive automatically. Commit bank and Remita payments, part payments and waivers here." actions={<Button icon={Plus} onClick={() => setDialog({ type: 'invoice' })}>Raise invoice</Button>} />
            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Stat label="Total received" value={money(grand)} accent />
                {totals.map((t) => <Stat key={t.purpose} label={t.purpose} value={money(t.total)} note={`${t.count.toLocaleString()} invoices with payments`} />)}
            </div>
            <Panel padded={false}>
                <div className="flex flex-wrap gap-3 border-b border-line px-5 py-3">
                    <SearchBox value={filters.search} placeholder="Reference, matric or surname" extra={{ purpose: filters.purpose, status: filters.status }} />
                    <select className="field-input max-w-[13rem]" value={filters.purpose || ''} onChange={(e) => go({ purpose: e.target.value || undefined })} aria-label="Purpose">
                        <option value="">All purposes</option>
                        {Object.entries(purposes).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                    </select>
                    <select className="field-input max-w-[10rem]" value={filters.status || ''} onChange={(e) => go({ status: e.target.value || undefined })} aria-label="Status">
                        <option value="">Any status</option><option value="paid">Paid</option><option value="part_paid">Part paid</option><option value="pending">Pending</option><option value="cancelled">Cancelled</option>
                    </select>
                </div>
                {invoices.data.length === 0 ? <div className="p-5"><EmptyState title="No invoices match" /></div> : (
                    <div className="px-5">
                        <Table>
                            <thead><tr><th>Reference</th><th>Payer</th><th>For</th><th className="num">Billed</th><th className="num">Paid</th><th>Status</th><th /></tr></thead>
                            <tbody>
                                {invoices.data.map((i) => (
                                    <Fragment key={i.reference}>
                                        <tr>
                                            <td><button className="font-mono text-xs text-forest-800 hover:underline" onClick={() => setExpanded(expanded === i.id ? null : i.id)}>{i.reference}</button></td>
                                            <td><span className="font-medium">{i.payer}</span><span className="block text-xs text-muted">{i.identifier}</span></td>
                                            <td className="text-sm">{i.purpose}</td>
                                            <td className="num">{money(i.amount)}</td>
                                            <td className="num">{money(i.amount_paid)}{i.balance > 0 && i.amount_paid > 0 && <span className="block text-xs text-muted">bal. {money(i.balance)}</span>}</td>
                                            <td><Badge status={i.raw_status}>{sentence(i.raw_status)}</Badge></td>
                                            <td className="text-right whitespace-nowrap">
                                                {['pending', 'part_paid'].includes(i.raw_status) && (
                                                    <>
                                                        <Button size="sm" variant="secondary" icon={Banknote} onClick={() => setDialog({ type: 'payment', invoice: i })}>Commit</Button>{' '}
                                                        <Button size="sm" variant="ghost" icon={HandCoins} onClick={() => setDialog({ type: 'waiver', invoice: i })}>Waiver</Button>
                                                    </>
                                                )}
                                                {i.raw_status === 'pending' && <button className="ml-1 rounded p-1.5 text-muted hover:text-torch-600" onClick={() => cancel(i)} aria-label="Cancel invoice"><Ban className="size-4" /></button>}
                                            </td>
                                        </tr>
                                        {expanded === i.id && (
                                            <tr><td colSpan={7} className="bg-paper">
                                                {i.payments.length === 0 ? <p className="text-sm text-muted">No payments yet.{i.note ? ` Note: ${i.note}` : ''}</p> : (
                                                    <ul className="space-y-1 text-sm">{i.payments.map((p, k) => (
                                                        <li key={k}>{p.date}: <strong>{money(p.amount)}</strong> {p.kind === 'waiver' ? 'waiver' : `via ${p.channel}`}{p.reference ? `, ref ${p.reference}` : ''}{p.by ? `, committed by ${p.by}` : ', online'}{p.note ? `. ${p.note}` : ''}</li>
                                                    ))}</ul>
                                                )}
                                            </td></tr>
                                        )}
                                    </Fragment>
                                ))}
                            </tbody>
                        </Table>
                    </div>
                )}
                <div className="px-5 pb-4"><Pagination meta={invoices} /></div>
            </Panel>
            {dialog?.type === 'payment' && <RecordDialog invoice={dialog.invoice} kind="payment" onClose={() => setDialog(null)} />}
            {dialog?.type === 'waiver' && <RecordDialog invoice={dialog.invoice} kind="waiver" onClose={() => setDialog(null)} />}
            {dialog?.type === 'invoice' && <NewInvoice sessions={sessions} onClose={() => setDialog(null)} />}
        </PortalLayout>
    );
}
