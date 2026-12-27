/** Read-only displays shared by the applicant preview, the printed form and the staff review page. */

export function AlevelResults({ sittings }) {
    if (!sittings?.length) return <p className="text-sm text-muted">No A-level results entered.</p>;
    return (
        <div className="grid gap-6 sm:grid-cols-2">
            {sittings.map((s, i) => (
                <div key={i} className="break-inside-avoid">
                    <p className="mb-1 text-sm font-semibold">Sitting {i + 1}: {s.exam} <span className="font-normal text-muted">({s.exam_number})</span></p>
                    <table className="ledger text-[13px]">
                        <tbody>{s.results.map((r) => <tr key={r.subject}><td>{r.subject}</td><td className="num font-semibold">{r.grade}</td></tr>)}</tbody>
                    </table>
                </div>
            ))}
        </div>
    );
}

export function RefereeList({ referees }) {
    if (!referees?.length) return <p className="text-sm text-muted">No referees given.</p>;
    return (
        <ol className="grid gap-4 sm:grid-cols-2">
            {referees.map((r, i) => (
                <li key={i} className="break-inside-avoid rounded-md border border-line p-3 text-sm">
                    <p className="font-semibold text-forest-950">{i + 1}. {r.name}</p>
                    <p className="text-muted">{[r.occupation, r.organisation].filter(Boolean).join(', ')}</p>
                    {r.relationship && <p className="text-muted">Relationship: {r.relationship}</p>}
                    <p className="mt-1">{r.email}<br />{r.phone}</p>
                </li>
            ))}
        </ol>
    );
}

/** Next of kin or guardian: name, relationship and contacts. */
export function ContactPerson({ person, empty = 'Not given.' }) {
    if (!person) return <p className="text-sm text-muted">{empty}</p>;
    return (
        <dl className="grid grid-cols-[9rem_1fr] gap-y-1 text-sm">
            {[['Name', person.name], ['Relationship', person.relationship], ['Occupation', person.occupation], ['Phone', person.phone], ['Email', person.email], ['Address', person.address]]
                .filter(([, v]) => v)
                .map(([k, v]) => (
                    <div key={k} className="contents">
                        <dt className="text-muted">{k}</dt>
                        <dd className="font-medium">{v}</dd>
                    </div>
                ))}
        </dl>
    );
}
