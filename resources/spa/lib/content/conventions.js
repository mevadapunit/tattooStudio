import { format } from 'date-fns';
import { fmtDate } from '@/lib/format';

/** Convention eStatus → Badge tone. */
export const CONVENTION_TONE = { Pending: 'warning', Approved: 'success', Rejected: 'danger' };

/** "Dec 10 – 12, 2026", "Dec 30, 2026 – Jan 2, 2027", or one day. */
export function dateRange(a, b) {
    if (!a || !b || a === b) return fmtDate(a || b);
    const x = new Date(`${a}T00:00:00`);
    const y = new Date(`${b}T00:00:00`);
    if (x.getFullYear() !== y.getFullYear()) return `${fmtDate(a)} – ${fmtDate(b)}`;
    if (x.getMonth() === y.getMonth()) return `${format(x, 'MMM d')} – ${format(y, 'd, yyyy')}`;
    return `${format(x, 'MMM d')} – ${format(y, 'MMM d, yyyy')}`;
}
export const place = (c) => [c.city, c.state].filter(Boolean).join(', ');
export const fullAddress = (c) => [c.streetAddress, place(c), c.zip].filter(Boolean).join(', ');

/** "5551234567" → "(555) 123-4567"; anything else as stored. */
export function fmtPhone(p) {
    const d = String(p ?? '').replace(/\D/g, '');
    if (d.length === 10) return `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}`;
    if (d.length === 11 && d[0] === '1') return `+1 (${d.slice(1, 4)}) ${d.slice(4, 7)}-${d.slice(7)}`;
    return p || null;
}
