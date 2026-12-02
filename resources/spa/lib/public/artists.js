import { auth } from '@/lib/auth';

// Shared bits of the public artist pages (tattoome-next components/site/artists/common.tsx).

/** Clean profile slug (tattoome-next artistSlug): "Tammy Green" → "tammy-green". */
export const artistSlug = (username) =>
    String(username ?? '')
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9._-]+/g, '-')
        .replace(/-{2,}/g, '-')
        .replace(/^[-.]+|[-.]+$/g, '');

/** Public profile address: /a/{slug}. */
export const profileHref = (username) => `/a/${encodeURIComponent(artistSlug(username))}`;

const throughLogin = (target) => (auth.user?.role === 'CUSTOMER' ? target : `/login?role=customer&next=${encodeURIComponent(target)}`);
/** "Book now": the artist's page in the customer panel, through the customer sign-in for visitors. */
export const bookHref = (ref) => throughLogin(`/account/artists/${ref}`);
/** "Get a quote": the customer quote form for this artist, through the customer sign-in for visitors. */
export const quoteHref = (ref) => throughLogin(`/account/quotes/new?artist=${encodeURIComponent(ref)}`);

/** Filters → address bar (replaceState, so history isn't spammed); empty values are left out. */
export function writeParams(values) {
    const p = new URLSearchParams();
    for (const [k, v] of Object.entries(values)) if (v) p.set(k, v);
    const qs = p.toString();
    const next = `${window.location.pathname}${qs ? `?${qs}` : ''}`;
    if (next !== `${window.location.pathname}${window.location.search}`) window.history.replaceState(window.history.state, '', next);
}

export const initials = (name) =>
    String(name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .map((w) => w[0])
        .filter((_, i, a) => i === 0 || i === a.length - 1)
        .join('')
        .toUpperCase();

/** "2026-12-04" → "Dec 4, 2026". */
export const fmtDay = (v) => {
    if (!v) return '';
    const d = new Date(`${String(v).slice(0, 10)}T12:00:00`);
    return Number.isNaN(d.getTime()) ? String(v) : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};
