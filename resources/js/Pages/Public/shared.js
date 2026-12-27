/** Helpers shared by the public admissions pages. */

export const MODE_LABELS = { UTME: 'UTME', DE: 'Direct Entry', PG: 'Postgraduate', DIPLOMA: 'Diploma' };

export const modesText = (modes = []) => {
    const labels = modes.map((m) => MODE_LABELS[m] || m);
    if (modes.length === 1 && modes[0] === 'UTME') return 'UTME only';
    return labels.length > 1 ? `${labels.slice(0, -1).join(', ')} and ${labels.at(-1)}` : labels[0] || '';
};

export const years = (n) => (n ? `${n} year${Number(n) === 1 ? '' : 's'}` : null);

/** "Postgraduate", "Undergraduate" or "Programmes", from the entry routes on offer. */
export const levelLabel = (modes = []) => {
    if (modes.length && modes.every((m) => m === 'PG')) return 'Postgraduate';
    if (modes.length && modes.every((m) => ['UTME', 'DE'].includes(m))) return 'Undergraduate';
    return 'Programmes';
};

/**
 * The chip on a programme row: how the applicant's JAMB score compares with the cut-off.
 * Programmes that do not take UTME applicants show their entry route instead.
 */
export function scoreChip(programme, score, minScore) {
    if (!programme.entry_modes.includes('UTME')) {
        return { tone: 'grey', text: `${MODE_LABELS[programme.entry_modes[0]] || 'Direct'} entry` };
    }
    const s = score === '' || score === null || score === undefined ? null : Number(score);
    const cutoff = programme.utme_cutoff;
    if (cutoff) {
        if (s === null) return { tone: 'plain', text: `Cut-off ${cutoff}` };
        return s < cutoff ? { tone: 'red', text: `Cut-off ${cutoff} · above your score` } : { tone: 'green', text: `Cut-off ${cutoff} · you qualify` };
    }
    if (s !== null && minScore) return s >= minScore ? { tone: 'green', text: 'You qualify' } : { tone: 'red', text: `Below the ${minScore} minimum` };
    return { tone: 'grey', text: 'Cut-off set by department' };
}

export const chipClass = {
    green: 'bg-forest-50 text-forest-900',
    red: 'bg-alert-50 text-alert-800',
    grey: 'bg-cream text-muted ring-1 ring-sand',
    plain: 'bg-white text-ink ring-1 ring-sand',
};
