import { Link } from '@inertiajs/react';
import clsx from 'clsx';
import PrintLayout from '@/Layouts/PrintLayout';
import { sentence } from '@/lib/format';

const forms = [
    ['sif', 'Student information form'],
    ['medical', 'Medical form'],
    ['oath', 'Matriculation oath'],
    ['admission-letter', 'Admission letter'],
];

function Row({ label, children }) {
    return (
        <div className="contents">
            <dt className="text-muted">{label}</dt>
            <dd className="font-medium">{children || '—'}</dd>
        </div>
    );
}

function Header({ student }) {
    return (
        <div className="flex items-start gap-6">
            <dl className="grid flex-1 grid-cols-[10rem_1fr] gap-y-1 text-sm">
                <Row label="Name">{student.name}</Row>
                <Row label="Matric number">{student.matric_no}</Row>
                <Row label="Programme">{student.programme}</Row>
                <Row label="Department">{student.department}</Row>
                <Row label="Faculty">{student.faculty}</Row>
                <Row label="Level">{student.level}</Row>
            </dl>
            <div className="flex h-32 w-28 shrink-0 items-center justify-center border border-line bg-paper text-xs text-muted">
                {student.photo_url ? <img src={student.photo_url} alt="" className="size-full object-cover" /> : 'Photo'}
            </div>
        </div>
    );
}

function Signatures({ labels, student }) {
    return (
        <div className={clsx('mt-14 grid gap-8 text-center text-xs', labels.length === 3 ? 'grid-cols-3' : 'grid-cols-2')}>
            {labels.map((l, i) => (
                <div key={l}>
                    {i === 0 && student.signature_url ? <img src={student.signature_url} alt="" className="mx-auto mb-1 h-10 object-contain" /> : <div className="h-11" />}
                    <p className="border-t border-ink pt-1">{l}</p>
                </div>
            ))}
        </div>
    );
}

function Sif({ student }) {
    return (
        <>
            <Header student={student} />
            <h2 className="mt-8 mb-2 text-base font-semibold text-forest-900">Personal details</h2>
            <dl className="grid grid-cols-[10rem_1fr] gap-y-1 text-sm sm:grid-cols-[10rem_1fr_10rem_1fr]">
                <Row label="Sex">{sentence(student.gender || '')}</Row>
                <Row label="Date of birth">{student.date_of_birth}</Row>
                <Row label="State and LGA">{student.origin}</Row>
                <Row label="Religion">{student.religion}</Row>
                <Row label="Marital status">{sentence(student.marital_status || '')}</Row>
                <Row label="Phone">{student.phone}</Row>
                <Row label="Email">{student.email}</Row>
                <Row label="Entry">{student.entry_session} ({student.entry_mode}, {student.entry_level} level)</Row>
            </dl>
            <dl className="mt-3 grid grid-cols-[10rem_1fr] gap-y-1 text-sm">
                <Row label="Contact address">{student.contact_address}</Row>
                <Row label="Home address">{student.permanent_address}</Row>
                <Row label="Next of kin">{student.nok.join(', ')}</Row>
                <Row label="Sponsor">{student.sponsor.join(', ')}</Row>
            </dl>
            <h2 className="mt-8 mb-2 text-base font-semibold text-forest-900">Schools attended</h2>
            {student.schools.length === 0 ? <p className="text-sm text-muted">None recorded.</p> : (
                <table className="ledger text-[13px]">
                    <thead><tr><th>School</th><th>Qualification</th><th className="num">From</th><th className="num">To</th></tr></thead>
                    <tbody>{student.schools.map((s, i) => <tr key={i}><td>{s.name}</td><td>{s.qualification}</td><td className="num">{s.from_year}</td><td className="num">{s.to_year}</td></tr>)}</tbody>
                </table>
            )}
            <p className="mt-8 text-sm">I certify that the information above is correct.</p>
            <Signatures labels={["Student's signature and date", 'Registry officer']} student={student} />
        </>
    );
}

function Medical({ student }) {
    const sections = [
        ['Medical history', ['Allergies', 'Long-term illness (e.g. asthma, sickle cell, epilepsy, diabetes)', 'Current medication', 'Previous surgery or admission', 'Disability or special needs']],
        ['Examination (to be completed by the University medical officer)', ['Height (cm) / Weight (kg)', 'Blood pressure', 'Pulse', 'Visual acuity (R / L)', 'Hearing', 'Chest', 'Cardiovascular system', 'Abdomen', 'Genotype / blood group']],
        ['Laboratory', ['Urinalysis', 'Haemoglobin / PCV', 'Chest X-ray', 'Other tests']],
    ];
    return (
        <>
            <Header student={student} />
            <dl className="mt-4 grid grid-cols-[10rem_1fr_10rem_1fr] gap-y-1 text-sm">
                <Row label="Sex">{sentence(student.gender || '')}</Row>
                <Row label="Date of birth">{student.date_of_birth}</Row>
                <Row label="Phone">{student.phone}</Row>
                <Row label="Next of kin">{student.nok.slice(0, 1).concat(student.nok.slice(2, 3)).join(', ')}</Row>
            </dl>
            {sections.map(([title, fields]) => (
                <section key={title} className="mt-6 break-inside-avoid">
                    <h2 className="mb-2 text-base font-semibold text-forest-900">{title}</h2>
                    <table className="ledger text-[13px]"><tbody>{fields.map((f) => <tr key={f}><td className="w-1/2">{f}</td><td className="h-8" /></tr>)}</tbody></table>
                </section>
            ))}
            <p className="mt-6 text-sm">Fit for studies:  Yes  /  No  /  Fit with conditions: ________________________________</p>
            <Signatures labels={["Student's signature", 'Medical officer, name and stamp', 'Date']} student={student} />
        </>
    );
}

function Oath({ student, oath }) {
    return (
        <>
            <Header student={student} />
            <div className="mt-8 font-serif text-[15px] leading-relaxed whitespace-pre-line">{oath || 'The text of the oath has not been set yet. Ask the ICT unit.'}</div>
            <Signatures labels={["Student's signature and date", 'Witnessed by (Registrar or representative)']} student={student} />
        </>
    );
}

function AdmissionLetter({ student }) {
    return (
        <>
            <div className="flex items-start justify-between gap-6 text-sm">
                <div className="space-y-0.5">
                    <p>Matric No: {student.matric_no}</p>
                    {student.application_no && <p>Ref: {student.application_no}</p>}
                    {student.admission_date && <p>Date: {student.admission_date}</p>}
                </div>
                {student.photo_url && <img src={student.photo_url} alt="" className="h-28 w-24 border border-line object-cover" />}
            </div>
            <div className="mt-6 space-y-4 font-serif text-[15px] leading-relaxed">
                <p>Dear <strong>{student.name}</strong>,</p>
                <p>
                    This is to confirm that you were offered admission into the {student.duration}-year programme leading to the award of <strong>{student.programme}</strong> in the
                    Department of {student.department}, {student.faculty}, from the {student.entry_session} academic session{student.entry_mode === 'DE' ? ', at 200 level (Direct Entry)' : ''},
                    and that you accepted the offer and were registered with the matric number above.
                </p>
                <p>This letter is issued for your records. Its authenticity can be checked by scanning the QR code.</p>
            </div>
            <div className="mt-14 text-sm">
                <p className="w-72 border-t border-ink pt-1 font-semibold">Registrar</p>
                <p className="text-muted">Sheikh Abubakar Gumi University, Kaduna</p>
            </div>
        </>
    );
}

export default function PrintForm({ form, title, student, oath, verifyUrl, printedAt }) {
    return (
        <PrintLayout title={title} docTitle={title} backHref="/student/profile" verifyUrl={verifyUrl}>
            <nav className="no-print -mt-2 mb-6 flex flex-wrap gap-2" aria-label="Forms">
                {forms.map(([k, l]) => (
                    <Link key={k} href={`/student/forms/${k}`} className={clsx('rounded-full border px-3 py-1 text-xs font-semibold', k === form ? 'border-forest-800 bg-forest-800 text-white' : 'border-line text-forest-800 hover:border-forest-600')}>{l}</Link>
                ))}
            </nav>
            {form === 'sif' && <Sif student={student} />}
            {form === 'medical' && <Medical student={student} />}
            {form === 'oath' && <Oath student={student} oath={oath} />}
            {form === 'admission-letter' && <AdmissionLetter student={student} />}
            <p className="mt-8 text-xs text-muted">Printed {printedAt}.</p>
        </PrintLayout>
    );
}
