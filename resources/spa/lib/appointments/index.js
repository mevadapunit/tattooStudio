import { reactive } from 'vue';
import { format } from 'date-fns';
import { auth } from '@/lib/auth';
import { wall } from '@/lib/utils';

/** Panel context: admin pages live under /admin, artist / sales / front desk under /studio. */
export function panel() {
    const role = auth.user?.role;
    return {
        base: role === 'ADMIN' ? '/admin' : '/studio',
        role,
        isArtist: role === 'ARTIST',
        studioAdmin: Boolean(auth.user?.studioAdmin),
        /** Admin and sales see several artists: artist column, filter and picker. */
        multiArtist: role === 'ADMIN' || role === 'SALES',
    };
}

/** Bumped after every change so open lists, calendars and sheets reload. */
export const changes = reactive({ n: 0 });
export const changed = () => changes.n++;

/** Options of the Blade booking form. */
export const SIZES = ['Size of a Credit Card', 'Palm Sized', 'Hand Sized', 'Half-Sleeve or Larger', "Haven't Decided"];
export const COLORS = ['Color', 'Black & Grey', "Haven't Decided"];
export const TIMEFRAMES = ['Next few days', 'Next week', 'Next month', "I'm flexible"];
export const BUDGETS = ['Under $100', '$100 - $200', '$200 - $500', '$500 - $1000', 'Over $1000'];

/** [{value,label}] with the current value kept when it isn't one of the options. */
export const opts = (list, current) => [...new Set([...(current && !list.includes(current) ? [current] : []), ...list])].map((v) => ({ value: v, label: v }));

export const CLOSED = ['CANCELLED', 'CANCELLATION_REQUESTED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];
export const isClosed = (s) => CLOSED.includes(s);

/** Calendar colour per status (tones from components/ui/tones.js). */
export const CAL_TONE = {
    BOOKED_DEPOSIT_REQUIRED: 'warning',
    DEPOSIT_SUBMITTED: 'warning',
    DEPOSIT_VERIFICATION_FAILED: 'danger',
    DEPOSIT_VERIFIED: 'success',
    BOOKED_NO_DEPOSIT: 'neutral',
    CONFIRMED: 'info',
    RESCHEDULE_REQUESTED: 'accent',
    RESCHEDULED: 'accent',
    CANCELLATION_REQUESTED: 'neutral',
    CANCELLED: 'neutral',
    REFUND_INITIATED: 'neutral',
    REFUND_COMPLETED: 'neutral',
};

export const fmtWall = (v, pattern = 'EEE, MMM d · h:mm a') => {
    const d = wall(v);
    return d && !Number.isNaN(d.getTime()) ? format(d, pattern) : '—';
};
export const fmtRange = (a) => {
    const s = wall(a.startAt);
    const e = wall(a.endAt);
    if (!s) return 'Not scheduled';
    return `${format(s, 'h:mm a')}${e ? ` – ${format(e, 'h:mm a')}` : ''}`;
};
export const hoursLabel = (h) => (h == null ? '—' : `${Number.isInteger(h) ? h : Number(h).toFixed(1)} hr${h === 1 ? '' : 's'}`);

/** Shop (Los Angeles) clock: { day: 'yyyy-MM-dd', hour, minute }. */
export function shopNow(now = new Date()) {
    const p = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Los_Angeles', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(now);
    const g = (t) => p.find((x) => x.type === t)?.value ?? '';
    return { day: `${g('year')}-${g('month')}-${g('day')}`, hour: Number(g('hour')), minute: Number(g('minute')) };
}

export const fmtPhone = (p) => {
    const d = String(p ?? '').replace(/\D/g, '');
    return d.length === 10 ? `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}` : p || '';
};

/** Appointment status labels and colours (tattoome-next APPOINTMENT_STATUS_META, artist-side wording). */
export const APPT_STATUS = {
    BOOKED_DEPOSIT_REQUIRED: { label: 'Held · awaiting deposit', tone: 'warning' },
    DEPOSIT_SUBMITTED: { label: 'Verify deposit', tone: 'info' },
    DEPOSIT_VERIFICATION_FAILED: { label: 'Deposit rejected', tone: 'danger' },
    DEPOSIT_VERIFIED: { label: 'Booked · deposit paid', tone: 'success' },
    BOOKED_NO_DEPOSIT: { label: 'Booked (no deposit)', tone: 'neutral' },
    CONFIRMED: { label: 'Confirmed', tone: 'success' },
    RESCHEDULE_REQUESTED: { label: 'Reschedule requested', tone: 'warning' },
    RESCHEDULED: { label: 'Rescheduled', tone: 'accent' },
    CANCELLATION_REQUESTED: { label: 'Cancellation requested', tone: 'warning' },
    CANCELLED: { label: 'Cancelled', tone: 'neutral' },
    REFUND_INITIATED: { label: 'Refund initiated', tone: 'accent' },
    REFUND_COMPLETED: { label: 'Refund completed', tone: 'neutral' },
};
