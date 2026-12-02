import { useRoute } from 'vue-router';
import { computed } from 'vue';
import { auth } from '@/lib/auth';

/** Panel root for the current page: '/admin' or '/studio' (money screens are shared). */
export function usePanelBase() {
    const route = useRoute();
    return computed(() => (route.path.startsWith('/admin') ? '/admin' : '/studio'));
}

/** Who is looking: artists see their own money; admin / sales get an artist column + picker. */
export function moneyRole() {
    const role = auth.user?.role;
    return { isArtist: role === 'ARTIST', isAdmin: role === 'ADMIN', isSales: role === 'SALES', multi: role === 'ADMIN' || role === 'SALES', studioAdmin: !!auth.user?.studioAdmin };
}
export const isMulti = () => moneyRole().multi;

/** Artist payment methods (stored lower-cased, spaces → "_"). Same list as the server enum. */
export const PAYMENT_METHODS = [
    { value: 'cash', label: 'Cash' },
    { value: 'check', label: 'Check' },
    { value: 'cc', label: 'Credit card' },
    { value: 'venmo', label: 'Venmo' },
    { value: 'zelle', label: 'Zelle' },
    { value: 'cashapp', label: 'Cash App' },
    { value: 'paypal', label: 'PayPal' },
    { value: 'applepay', label: 'Apple Pay' },
    { value: 'googlepay', label: 'Google Pay' },
];
export const methodKey = (m) => String(m ?? '').trim().toLowerCase().replace(/\s+/g, '_');
export function payMethodLabel(m) {
    if (!m) return '—';
    const k = methodKey(m);
    const known = PAYMENT_METHODS.find((p) => p.value === k);
    if (known) return known.label;
    if (k === 'deposit') return 'Deposit';
    return k.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}
/** "cash, cc" or ['cash','cc'] → "Cash, Credit card". */
export function methodLabel(m) {
    const list = Array.isArray(m) ? m : String(m ?? '').split(',');
    const out = list.map((x) => String(x).trim()).filter(Boolean).map(payMethodLabel);
    return out.length ? out.join(', ') : '—';
}
export const methodOptions = (methods) => (methods?.length ? methods : PAYMENT_METHODS.map((m) => m.value)).map((m) => ({ value: m, label: payMethodLabel(m) }));
export const isCard = (m) => {
    const k = methodKey(m);
    return k === 'cc' || k.includes('credit');
};

export const round2 = (n) => Math.round(((Number(n) || 0) + Number.EPSILON) * 100) / 100;
export const n = (v) => (Number.isFinite(Number(v)) ? Number(v) : 0);

/**
 * Card fee the artist bears, same switch as the server (artist_data.cc_fees):
 * "1" shop absorbs, "2" amount × fee% × shop%, "3" amount × fee%.
 */
export function ccFee(amount, s) {
    const a = Number(amount) || 0;
    if (!s || a <= 0) return 0;
    const pct = (Number(s.ccFeesPercentage) || 0) / 100;
    const mode = String(s.ccFees ?? '');
    if (mode === '2') return round2(a * pct * ((Number(s.shopPercentage) || 0) / 100));
    if (mode === '3') return round2(a * pct);
    return 0;
}
/** Shop / artist split of collected money (tips go 100% to the artist). */
export function splitShares(collected, shopPercentage) {
    const shop = round2((collected * (Number(shopPercentage) || 0)) / 100);
    return { shop, artist: round2(collected - shop) };
}

/** PAID / PARTIAL / UNPAID from a row's due and paid. */
export const statusOf = (r) => (r.due <= 0 ? 'PAID' : r.paid > 0 ? 'PARTIAL' : 'UNPAID');
/** Legacy helper (other modules): [label, tone]. */
export function paymentStatus(p) {
    if (p.isArchived ?? p.archived) return ['Archived', 'neutral'];
    if (p.due <= 0) return ['Paid', 'success'];
    if (p.paid > 0) return ['Balance due', 'warning'];
    return ['Unpaid', 'danger'];
}

/** Placeholder walk-in addresses (…@walk-in.invalid) can't receive mail. */
export const hasEmail = (e) => !!e && !String(e).endsWith('.invalid');
/** The consent gate blocks a payment when the form is missing and the link can be sent. */
export const consentBlocks = (consent, canSend, required = true) => !!consent && required && !consent.submitted && canSend;

export const EXPENSE_METHODS = ['Credit Card', 'Cash', 'Debit Card', 'Check', 'Zelle', 'PayPal', 'Venmo', 'ACH'];
export const EXPENSE_CATEGORIES = [
    { value: 'ADVERTISING', label: 'Advertising' },
    { value: 'BANKING', label: 'Banking' },
    { value: 'BUSINESS', label: 'Business' },
    { value: 'EDUCATION', label: 'Education' },
    { value: 'ELECTRONICS', label: 'Electronics' },
    { value: 'EQUIPMENT', label: 'Equipment' },
    { value: 'HOME_OFFICE', label: 'Home Office' },
    { value: 'INSURANCE', label: 'Insurance' },
    { value: 'MEALS', label: 'Meals' },
    { value: 'PROFESSIONAL_FEES', label: 'Professional Fees' },
    { value: 'SHOP', label: 'Shop' },
    { value: 'SOFTWARE_SUBSCRIPTIONS', label: 'Software & Subscriptions' },
    { value: 'SUPPLIES', label: 'Supplies' },
    { value: 'TRAVEL', label: 'Travel' },
    { value: 'VEHICLE', label: 'Vehicle' },
];
export const CC_FEE_MODES = [
    { value: '1', label: 'Credit card fees paid by the shop' },
    { value: '2', label: 'Credit card fees shared using the shop percentage' },
    { value: '3', label: 'Credit card fees charged to the artist' },
];

/** "YYYY-MM-DD" → "MM/DD/YYYY" (print reports). */
export const mdy = (d) => (d ? `${d.slice(5, 7)}/${d.slice(8, 10)}/${d.slice(0, 4)}` : '—');

/** Query string for the report links (same filters as the ledger). */
export function reportQuery(f, q) {
    return Object.fromEntries(Object.entries({ from: f.from, to: f.to, customerId: f.customerId, artistId: f.artistId, q }).filter(([, v]) => v));
}
