import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Alert } from '@/Components/ui';

export default function Flash() {
    const { flash, errors } = usePage().props;
    const [shown, setShown] = useState({ success: flash.success, error: flash.error });

    useEffect(() => setShown({ success: flash.success, error: flash.error }), [flash.success, flash.error]);

    // Errors not tied to a visible field (e.g. "sheet") are shown as a banner.
    const general = Object.entries(errors || {}).filter(([k]) => ['sheet', 'scores', 'course_ids', 'sittings', 'file', 'photo', 'type'].includes(k) || k.startsWith('scores.'));

    if (!shown.success && !shown.error && !general.length) return null;

    return (
        <div className="mb-5 space-y-2">
            {shown.success && <Alert tone="green" onClose={() => setShown((s) => ({ ...s, success: null }))}>{shown.success}</Alert>}
            {shown.error && <Alert tone="red" onClose={() => setShown((s) => ({ ...s, error: null }))}>{shown.error}</Alert>}
            {general.length > 0 && (
                <Alert tone="red" title={general.length > 1 ? 'Some entries need attention' : undefined}>
                    {general.length === 1 ? general[0][1] : (
                        <ul className="list-disc pl-5">{general.slice(0, 8).map(([k, v]) => <li key={k}>{v}</li>)}</ul>
                    )}
                </Alert>
            )}
        </div>
    );
}
