// Module: customer. Shared lists, labels and small helpers.

export const US_STATES = [
    'Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut', 'Delaware', 'Florida', 'Georgia',
    'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa', 'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland',
    'Massachusetts', 'Michigan', 'Minnesota', 'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire', 'New Jersey',
    'New Mexico', 'New York', 'North Carolina', 'North Dakota', 'Ohio', 'Oklahoma', 'Oregon', 'Pennsylvania', 'Rhode Island', 'South Carolina',
    'South Dakota', 'Tennessee', 'Texas', 'Utah', 'Vermont', 'Virginia', 'Washington', 'West Virginia', 'Wisconsin', 'Wyoming',
];

/** Customer-facing appointment wording (reference CUSTOMER_APPOINTMENT_LABELS) and tones. */
export const APPT_STATUS = {
    BOOKED_DEPOSIT_REQUIRED: ['Time Held · Deposit Due', 'warning'],
    DEPOSIT_SUBMITTED: ['Deposit Sent · Being Checked', 'info'],
    DEPOSIT_VERIFICATION_FAILED: ['Deposit Verification Failed', 'danger'],
    DEPOSIT_VERIFIED: ['Booked · Deposit Paid', 'success'],
    BOOKED_NO_DEPOSIT: ['Booked (No Deposit)', 'info'],
    CONFIRMED: ['Confirmed Booking', 'success'],
    RESCHEDULE_REQUESTED: ['Reschedule Requested by Customer', 'warning'],
    RESCHEDULED: ['Rescheduled Booking', 'info'],
    CANCELLATION_REQUESTED: ['Cancellation Requested', 'warning'],
    CANCELLED: ['Booking Cancelled', 'neutral'],
    REFUND_INITIATED: ['Refund Initiated', 'accent'],
    REFUND_COMPLETED: ['Refund Completed', 'neutral'],
};

/** Short status chips (reference StatusBadge): appointment, quote and invoice statuses. */
export const SHORT_STATUS = {
    BOOKED_DEPOSIT_REQUIRED: ['Held · deposit due', 'warning'],
    DEPOSIT_SUBMITTED: ['Deposit sent', 'info'],
    DEPOSIT_VERIFICATION_FAILED: ['Deposit failed', 'danger'],
    DEPOSIT_VERIFIED: ['Booked · deposit paid', 'success'],
    BOOKED_NO_DEPOSIT: ['Booked', 'info'],
    CONFIRMED: ['Confirmed', 'success'],
    RESCHEDULE_REQUESTED: ['Reschedule requested', 'warning'],
    RESCHEDULED: ['Rescheduled', 'info'],
    CANCELLATION_REQUESTED: ['Cancel requested', 'warning'],
    CANCELLED: ['Cancelled', 'neutral'],
    REFUND_INITIATED: ['Refund started', 'accent'],
    REFUND_COMPLETED: ['Refunded', 'neutral'],
    REQUESTED: ['Requested', 'info'],
    PRICE_PROPOSED: ['Price proposed', 'accent'],
    DISCOUNT_OFFERED: ['Discount offered', 'accent'],
    APPOINTMENT_BOOKED: ['Booked', 'success'],
    CANCELLED_APPOINTMENT: ['Cancelled', 'neutral'],
    PAID: ['Paid', 'success'],
    PARTIAL: ['Partly paid', 'warning'],
    UNPAID: ['Unpaid', 'danger'],
};

/** Quote chip: a booked quote whose time is only held shows the held state. */
export const quoteChip = (q) => (q.status === 'APPOINTMENT_BOOKED' && q.appointment?.status === 'BOOKED_DEPOSIT_REQUIRED' ? 'BOOKED_DEPOSIT_REQUIRED' : q.status);

export const CANCELLATION_POLICY = [
    'A deposit (usually $50–$200) secures your appointment and is deducted from your quoted price.',
    'Please reschedule or cancel at least 48 hours before your appointment.',
    "You can reschedule an appointment up to twice. Rescheduling more than once may put your deposit at risk (artist's discretion).",
    "Deposit refunds on cancellation are at the artist's discretion (allow 5–7 business days).",
    'Final drawings are usually shown on the day of your appointment.',
    'Clients under 18 need a signed parental waiver where the law allows it.',
];

export const CLOSED = ['CANCELLATION_REQUESTED', 'CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

/** Deposit / cancellation policy link used on every Blade booking page. */
export const POLICY_URL = 'https://tattoome.net/deposit-policy/';

/** (999) 999-9999 while typing; digits only are sent. */
export function formatPhone(v) {
    const d = String(v ?? '').replace(/\D/g, '').slice(0, 10);
    if (!d) return '';
    if (d.length <= 3) return `(${d}`;
    if (d.length <= 6) return `(${d.slice(0, 3)}) ${d.slice(3)}`;
    return `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}`;
}

/** "front-upper-arm-left" → "Front Upper Arm (Left)" when the API sent no name. */
export function zoneName(key) {
    if (!key) return '';
    const parts = key.split('-');
    const side = parts.at(-1) === 'left' || parts.at(-1) === 'right' ? parts.pop() : null;
    const words = parts.map((p) => (p === 'shoulderblade' ? 'Shoulder Blade' : p.charAt(0).toUpperCase() + p.slice(1))).join(' ');
    return side ? `${words} (${side[0].toUpperCase()}${side.slice(1)})` : words;
}

/** Today in shop time (America/Los_Angeles) as yyyy-MM-dd. */
export function shopToday() {
    const p = Object.fromEntries(
        new Intl.DateTimeFormat('en-US', { timeZone: 'America/Los_Angeles', year: 'numeric', month: '2-digit', day: '2-digit' })
            .formatToParts(new Date())
            .map((x) => [x.type, x.value]),
    );
    return `${p.year}-${p.month}-${p.day}`;
}

export const apptHref = (identifier, sub) => `/account/appointments/${encodeURIComponent(identifier)}${sub ? `/${sub}` : ''}`;
export const quoteHref = (q, sub) => `/account/quotes/${q?.id ?? q}${sub ? `/${sub}` : ''}`;
export const bookHref = (id) => `/account/quotes/${id}/book`;
export const artistHref = (id) => `/account/artists/${id}`;
export const quoteNewHref = (artistId) => `/account/quotes/new${artistId ? `?artist=${artistId}` : ''}`;

/** Shop time (America/Los_Angeles): the API sends wall-clock stamps without an offset. */
export const SHOP_TZ = 'America/Los_Angeles';
export function tzHint() {
    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone !== SHOP_TZ ? "Times are shown in the studio's local time (Pacific)." : null;
    } catch {
        return null;
    }
}

/** "$150/hr" (cents only when there are any) and "1 yr" / "8 yrs". */
export const rate = (v) => `$${Number(v).toLocaleString('en-US', { minimumFractionDigits: Number(v) % 1 ? 2 : 0, maximumFractionDigits: 2 })}/hr`;
export const years = (n) => `${n} yr${n === 1 ? '' : 's'}`;

/** [code, name] for state pickers (the reference stores the 2-letter code). */
export const STATE_OPTIONS = [
    ['AL', 'Alabama'], ['AK', 'Alaska'], ['AZ', 'Arizona'], ['AR', 'Arkansas'], ['CA', 'California'], ['CO', 'Colorado'], ['CT', 'Connecticut'], ['DE', 'Delaware'],
    ['DC', 'District of Columbia'], ['FL', 'Florida'], ['GA', 'Georgia'], ['HI', 'Hawaii'], ['ID', 'Idaho'], ['IL', 'Illinois'], ['IN', 'Indiana'], ['IA', 'Iowa'],
    ['KS', 'Kansas'], ['KY', 'Kentucky'], ['LA', 'Louisiana'], ['ME', 'Maine'], ['MD', 'Maryland'], ['MA', 'Massachusetts'], ['MI', 'Michigan'], ['MN', 'Minnesota'],
    ['MS', 'Mississippi'], ['MO', 'Missouri'], ['MT', 'Montana'], ['NE', 'Nebraska'], ['NV', 'Nevada'], ['NH', 'New Hampshire'], ['NJ', 'New Jersey'], ['NM', 'New Mexico'],
    ['NY', 'New York'], ['NC', 'North Carolina'], ['ND', 'North Dakota'], ['OH', 'Ohio'], ['OK', 'Oklahoma'], ['OR', 'Oregon'], ['PA', 'Pennsylvania'], ['RI', 'Rhode Island'],
    ['SC', 'South Carolina'], ['SD', 'South Dakota'], ['TN', 'Tennessee'], ['TX', 'Texas'], ['UT', 'Utah'], ['VT', 'Vermont'], ['VA', 'Virginia'], ['WA', 'Washington'],
    ['WV', 'West Virginia'], ['WI', 'Wisconsin'], ['WY', 'Wyoming'],
];
