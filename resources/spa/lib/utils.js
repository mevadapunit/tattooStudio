import { clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs) {
    return twMerge(clsx(inputs));
}

const usd = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
const usdCompact = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', notation: 'compact', maximumFractionDigits: 1 });

const blank = (v) => v === null || v === undefined || v === '';
export const money = (v) => (blank(v) ? '—' : usd.format(Number(v)));
export const moneyCompact = (v) => (blank(v) ? '—' : usdCompact.format(Number(v)));
export const num = (v) => (blank(v) ? '—' : Number(v).toLocaleString('en-US'));

export const initials = (name = '') =>
    name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p[0].toUpperCase())
        .join('');

/**
 * Dates from the API are the shop's wall clock without an offset ("2026-11-30T14:00:00").
 * Parsing them as local time shows the same wall clock the Blade pages show.
 */
export const wall = (s) => (s ? new Date(s) : null);

/** Runtime config written by resources/views/spa.blade.php. */
export const TM = window.__TM__ ?? { base: '', apiBase: '/spa-api', asset: '', legacy: {} };
export const asset = (path) => `${TM.asset}/${String(path).replace(/^\//, '')}`;
