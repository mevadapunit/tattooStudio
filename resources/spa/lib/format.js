import { format, formatDistanceToNowStrict, isThisYear, isToday, isTomorrow, isYesterday } from 'date-fns';
import { wall } from './utils';

/**
 * Dates from the API are shop wall-clock strings ("2026-11-30T14:00:00") or days ("2026-11-30").
 * All helpers return "—" for empty values.
 */
const d = (v) => (v instanceof Date ? v : v ? wall(String(v).length === 10 ? `${v}T00:00:00` : v) : null);
const ok = (x) => x && !Number.isNaN(x.getTime());

export const fmtDate = (v) => (ok(d(v)) ? format(d(v), 'MMM d, yyyy') : '—');
export const fmtDateTime = (v) => (ok(d(v)) ? format(d(v), 'MMM d, yyyy · h:mm a') : '—');
export const fmtTime = (v) => (ok(d(v)) ? format(d(v), 'h:mm a') : '—');
export const fmtAgo = (v) => (ok(d(v)) ? `${formatDistanceToNowStrict(d(v))} ago` : '—');
/** "Today 2:00 PM", "Tomorrow …", "Yesterday …", "Dec 4 · 2:00 PM", "Dec 4, 2025 · 2:00 PM" (tattoome-next fmtSmart). */
export function fmtSmart(v) {
    const x = d(v);
    if (!ok(x)) return '—';
    const t = format(x, 'h:mm a');
    if (isToday(x)) return `Today ${t}`;
    if (isTomorrow(x)) return `Tomorrow ${t}`;
    if (isYesterday(x)) return `Yesterday ${t}`;
    return format(x, isThisYear(x) ? 'MMM d · h:mm a' : 'MMM d, yyyy · h:mm a');
}
/** Date → "yyyy-MM-dd" for <input type="date"> and API filters. */
export const isoDay = (v) => (ok(d(v)) ? format(d(v), 'yyyy-MM-dd') : '');
