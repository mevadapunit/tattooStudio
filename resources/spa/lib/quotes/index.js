import { computed } from 'vue';
import { auth } from '@/lib/auth';

/** Panel root and whether the list spans several artists (admin / sales). */
export function usePanel() {
    return {
        base: computed(() => (auth.user?.role === 'ADMIN' ? '/admin' : '/studio')),
        multiArtist: computed(() => auth.user?.role === 'ADMIN' || auth.user?.role === 'SALES'),
        isArtist: computed(() => auth.user?.role === 'ARTIST'),
        studioAdmin: computed(() => !!auth.user?.studioAdmin),
    };
}

/** Quote status (quotes.status) → label + badge tone, as the Blade badges. */
export const QUOTE_STATUS = {
    Requested: ['Requested', 'info'],
    PriceProposed: ['Price proposed', 'accent'],
    DiscountOffered: ['Discount offered', 'warning'],
    AppointmentBooked: ['Appointment booked', 'success'],
    CancelledAppointment: ['Cancelled appointment', 'neutral'],
};

export const QUOTE_TABS = [
    { value: 'all', label: 'All' },
    { value: 'Requested', label: 'New' },
    { value: 'PriceProposed', label: 'Priced' },
    { value: 'DiscountOffered', label: 'Discounted' },
    { value: 'AppointmentBooked', label: 'Booked' },
    { value: 'CancelledAppointment', label: 'Cancelled' },
];

/** Consent form state from link_send_status 0 / 1 / 2. */
export const CONSENT = {
    not_sent: ['Not sent', 'neutral'],
    sent: ['Awaiting form', 'warning'],
    submitted: ['Form submitted', 'success'],
    none: ['No form', 'neutral'],
};

export const DIFFICULTY = [
    { value: 'Low', label: 'Low' },
    { value: 'Med', label: 'Medium' },
    { value: 'High', label: 'High' },
];

/**
 * "AI price" from the Blade quote modal: ((100 × hours × difficulty) + colour) × age.
 * Same factors as the Blade page (unknown values count as 1 / 0).
 */
const AI = {
    hourlyRate: 100,
    difficulty: { Low: 1.2, Med: 1.5, High: 1.8 },
    color: { 'Black & Grey': 15, Color: 35, 'Full Color': 75, Realism: 150 },
    age: { '18-30': 1.1, '31-40': 1.3, '41+': 1.5 },
};
export function aiPrice({ hours, difficulty, color, ageGroup }) {
    const base = AI.hourlyRate * (Number(hours) || 0);
    const withDifficulty = base * (AI.difficulty[difficulty] ?? 1);
    const withColor = withDifficulty + (AI.color[color] ?? 0);
    return Math.round(withColor * (AI.age[ageGroup] ?? 1) * 100) / 100;
}

/** "front-upper-arm-left" → "Front upper arm left". */
export const placementLabel = (v) => (v ? String(v).replace(/[-_]+/g, ' ').replace(/^\w/, (c) => c.toUpperCase()) : null);

/** Field slot props → control attrs: <template #default="p"><Input v-bind="fieldProps(p)" … /></template> */
export const fieldProps = (p) => ({ id: p.id, invalid: p.invalid, 'aria-describedby': p.describedby });
