/** Mirrors GradingService on the server so lecturers see grades as they type. The server stays the source of truth. */
export function gradeFor(total, scale) {
    if (total === null || Number.isNaN(total)) return null;
    const rounded = Math.round(total);
    const band = [...scale].sort((a, b) => b.min_score - a.min_score).find((b) => rounded >= b.min_score);
    return band ? band.grade : 'F';
}

export const parseScore = (v) => (v === '' || v === null || v === undefined ? null : Number(v));
