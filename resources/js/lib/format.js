const naira = new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 });

export const money = (value) => naira.format(Number(value || 0));

/** "₦120,000", or null when there is no amount (so pages can hide it instead of showing ₦0). */
export const formatNaira = (value) => (value === null || value === undefined || value === '' ? null : naira.format(Number(value)));

export const number = (value, digits = 0) =>
    value === null || value === undefined || value === ''
        ? '—'
        : Number(value).toLocaleString('en-NG', { minimumFractionDigits: digits, maximumFractionDigits: digits });

export const gpa = (value) => (value === null || value === undefined ? '—' : Number(value).toFixed(2));

export const date = (value, opts = { day: 'numeric', month: 'short', year: 'numeric' }) =>
    value ? new Date(value).toLocaleDateString('en-GB', opts) : '—';

export const semesterName = (s) => (Number(s) === 2 ? 'Second semester' : 'First semester');

/** Matric numbers and session names use slashes; the address bar uses hyphens. */
export const publicKey = (value) => String(value ?? '').replaceAll('/', '-');

export const titleCase = (s = '') => s.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());

export const sentence = (s = '') => {
    const t = s.replace(/_/g, ' ');
    return t.charAt(0).toUpperCase() + t.slice(1);
};
