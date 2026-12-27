import PrintLayout from '@/Layouts/PrintLayout';

export default function AdmissionLetter({ letter, verifyUrl }) {
    return (
        <PrintLayout title="Admission letter" docTitle="Offer of provisional admission" backHref="/apply" verifyUrl={verifyUrl}>
            <div className="flex items-start justify-between gap-6 text-sm">
                <div className="space-y-0.5">
                    <p>Ref: {letter.application_no}</p>
                    {letter.jamb_no && <p>JAMB No: {letter.jamb_no}</p>}
                    <p>Date: {letter.date}</p>
                </div>
                {letter.photo_url && <img src={letter.photo_url} alt="" className="h-28 w-24 border border-line object-cover" />}
            </div>

            <div className="mt-6 space-y-4 font-serif text-[15px] leading-relaxed">
                <p>Dear <strong>{letter.name}</strong>,</p>
                <p>
                    I am pleased to inform you that you have been offered provisional admission into the {letter.duration}-year programme leading to the award of{' '}
                    <strong>{letter.programme}</strong> in the Department of {letter.department}, {letter.faculty}, for the {letter.session} academic session
                    {letter.entry_mode === 'DE' ? ', at 200 level (Direct Entry)' : ''}.
                </p>
                <p>This offer is subject to the following conditions:</p>
                <ol className="list-decimal space-y-1 pl-6">
                    <li>You pay the non-refundable acceptance fee and accept this offer through the Admissions portal within two weeks of this letter.</li>
                    <li>The originals of all credentials you submitted are verified at registration. If any is found to be false, this offer will be withdrawn.</li>
                    <li>You meet the minimum entry requirements for the programme, including five credits at not more than two sittings.</li>
                    <li>You complete registration, including payment of school fees, within the period announced by the University.</li>
                </ol>
                <p>Please accept my congratulations.</p>
            </div>

            <div className="mt-14 text-sm">
                <p className="w-72 border-t border-ink pt-1 font-semibold">Registrar</p>
                <p className="text-muted">Sheikh Abubakar Gumi University, Kaduna</p>
            </div>

        </PrintLayout>
    );
}
