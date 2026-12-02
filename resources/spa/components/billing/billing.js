import { Crown, Gift, Sparkles, Star } from 'lucide-vue-next';

/** "$25" / "$12.50" / "Free". */
export const perMonth = (price) => {
    const n = Number(price ?? 0);
    return n <= 0 ? 'Free' : `$${n.toLocaleString('en-US', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 })}`;
};

/** Icon per plan tier (gift / star / sparkles / crown, like the Blade cards). */
export const planIcon = (name = '', price = 0) => {
    const n = String(name).toLowerCase();
    if (Number(price) <= 0 || n.includes('limited')) return Gift;
    if (n.includes('elite')) return Crown;
    if (n.includes('premium')) return Sparkles;
    return Star;
};

export const ACTION_TYPES = {
    upgrade: { label: 'Upgrade', tone: 'success' },
    downgrade: { label: 'Downgrade', tone: 'warning' },
    manual_assign: { label: 'Manual assign', tone: 'info' },
    free_plan: { label: 'Free plan', tone: 'accent' },
};

/** Plan id 4 is the free plan: trials and Limited Access. */
export const LIMITED_PLAN_ID = 4;

/** Feature matrix sections, in pricing-page order. */
export const FEATURE_SECTIONS = ['USAGE', 'SCHEDULING', 'SOFTWARE FEATURES', 'COMMUNICATION', 'ARTIST PROFILE PAGE', 'ADVANCED FEATURES', 'ELITE FEATURES'];

export const FAILURE_TONE = { Pending: 'warning', Resolved: 'success', Stopped: 'danger', Retried: 'info' };

/** "(432) 424-2342" for a valid US number, otherwise the digits as entered. */
export function formatPhone(v) {
    const s = String(v ?? '').trim();
    if (!s) return '';
    const d = s.replace(/\D/g, '').replace(/^1(?=\d{10}$)/, '');
    return d.length === 10 && /^[2-9]/.test(d) ? `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}` : s;
}

