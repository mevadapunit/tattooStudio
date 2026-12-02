/** Helpers for the customers module (customers, client profile, referrals). */
import { US_STATES as STATES } from '@/lib/artists/options';

/** [code, name] pairs for the State select. */
export const US_STATES = STATES;

/** A stored state ("CA" or "California") → its code for the select. */
export function stateCode(v) {
    const s = String(v ?? '').trim();
    if (!s) return '';
    const hit = STATES.find(([code, name]) => code.toLowerCase() === s.toLowerCase() || name.toLowerCase() === s.toLowerCase());
    return hit ? hit[0] : '';
}

export const phoneHref = (raw) => {
    const d = String(raw ?? '').replace(/\D/g, '');
    return `tel:${d.length === 10 ? `+1${d}` : d.length ? `+${d}` : ''}`;
};

/** Referral statuses (API names) → [label, tone] (tattoome-next REFERRAL_STATUS_LABEL / REFERRAL_TONE). */
export const REFERRAL_STATUS = {
    PENDING: ['Pending', 'warning'],
    CONFIRMED: ['Confirmed', 'info'],
    ACCEPT: ['Accepted', 'success'],
    CREDIT: ['Credit earned', 'success'],
    DEBIT: ['Credit used', 'accent'],
    REJECT: ['Rejected', 'danger'],
    EXPIRED: ['Expired', 'neutral'],
};
export const REFERRAL_STATUS_OPTIONS = Object.entries(REFERRAL_STATUS).map(([value, [label]]) => ({ value, label }));

/** Dollars a referrer earns per paying referral. */
export const REFERRAL_CREDIT = 25;

/** "Expires in 3 days" / "Expires today" / "Expired". */
export function expiresLabel(expiresAt) {
    if (!expiresAt) return null;
    const ms = new Date(expiresAt).getTime() - Date.now();
    if (ms <= 0) return 'Expired';
    const days = Math.floor(ms / 86400000);
    if (days < 1) return 'Expires today';
    return `Expires in ${days} day${days === 1 ? '' : 's'}`;
}

/** "@handle" from a handle or an instagram.com URL. */
export function instagramLabel(handle) {
    if (!handle) return null;
    const h = String(handle).trim().replace(/^https?:\/\/(www\.)?instagram\.com\//i, '').replace(/\/.*$/, '').replace(/^@/, '');
    return `@${h}`;
}

/** Admin list "Created by": the creator's name, or Admin. */
export const createdByLabel = (c) => c.createdBy?.name ?? 'Admin';

export const SEX = { MALE: 'Male', FEMALE: 'Female', OTHER: 'Other' };
