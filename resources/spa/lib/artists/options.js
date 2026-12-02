import { auth } from '@/lib/auth';

/** Choices from the Blade artist create / edit form (values are what the database stores). */
export const LANGUAGES = ['English', 'Spanish', 'French', 'Italian', 'Chinese', 'Farsi', 'Other'];
export const PAYMENT_METHODS = ['Cash', 'Check', 'CC', 'Venmo', 'Zelle', 'CashApp', 'Paypal', 'ApplePay', 'GooglePay'];
export const PAYMENT_LABEL = { CC: 'Credit card', CashApp: 'Cash App', Paypal: 'PayPal', ApplePay: 'Apple Pay', GooglePay: 'Google Pay' };
export const WONT_DO = [
    'Offensive or Hate Symbols', 'Copyrighted Material', 'Inappropriate Imagery', 'Eyes', 'Genitals', 'Inner Lips',
    'Armpits', 'Bottom Of Foot', 'Palms', 'Toes', 'Breasts', 'Gang Symbols',
];
export const UNIQUE_OFFERINGS = [
    'Burns', 'Cover Ups', 'Free Hand', 'Hand Poke', 'Mastectomy', 'Melanated Skin', 'Phalloplasty', 'Scars', 'Tebori',
    'Top Surgery', 'Vegan Ink', 'Vitiligo',
];
export const OFFERING_LABEL = { Tebori: 'Tebori (hand poked)', Vitiligo: 'Vitiligo (skin condition)' };

/** Yes / no amenities; `on` is the Blade form's default. */
export const AMENITIES = [
    { key: 'walk_in_welcome', label: 'Walk-ins welcome', on: true },
    { key: 'certified_professionals', label: 'Certified professionals', on: true },
    { key: 'consultation_available', label: 'Consultations available', on: true },
    { key: 'parking', label: 'Parking available', on: true },
    { key: 'air_conditioned', label: 'Air conditioned', on: true },
    { key: 'water_available', label: 'Water available', on: true },
    { key: 'coffee_available', label: 'Coffee available', on: true },
    { key: 'mask_worn', label: 'Masks worn', on: true },
    { key: 'vaccinated_staff', label: 'Vaccinated staff', on: true },
    { key: 'wheel_chair_accessible', label: 'Wheelchair accessible', on: true },
    { key: 'bike_parking', label: 'Bike parking', on: true },
    { key: 'wifi_available', label: 'Wi-Fi available', on: true },
    { key: 'artist_of_the_year', label: 'Artist of the year', on: false },
];

export const CC_FEES = [
    { value: '1', label: 'Paid by the shop' },
    { value: '2', label: 'Shared using the shop percentage' },
    { value: '3', label: 'Charged to the artist' },
];

/** Week days: `col` is the time_tables column prefix (legacy spellings). */
export const DAYS = [
    { key: 'sunday', col: 'sunday', label: 'Sunday', short: 'Sun' },
    { key: 'monday', col: 'monday', label: 'Monday', short: 'Mon' },
    { key: 'tuesday', col: 'tuesday', label: 'Tuesday', short: 'Tue' },
    { key: 'wednesday', col: 'wednesday', label: 'Wednesday', short: 'Wed' },
    { key: 'thursday', col: 'thrusday', label: 'Thursday', short: 'Thu' },
    { key: 'friday', col: 'friday', label: 'Friday', short: 'Fri' },
    { key: 'saturday', col: 'saterday', label: 'Saturday', short: 'Sat' },
];

export const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/** "(555) 123-4567" from any digits; partial input stays readable while typing. */
export function formatPhone(v) {
    const d = String(v ?? '').replace(/\D/g, '').slice(0, 10);
    if (!d) return '';
    if (d.length < 4) return `(${d}`;
    if (d.length < 7) return `(${d.slice(0, 3)}) ${d.slice(3)}`;
    return `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}`;
}

/** "9:00 AM" from "09:00". */
export function fmtClock(hhmm) {
    const [h, m] = String(hhmm ?? '').split(':').map(Number);
    if (!Number.isFinite(h)) return '—';
    return `${((h + 11) % 12) + 1}:${String(m || 0).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`;
}

/** Panel base for artist pages: admins under /admin, sales people under /studio. */
export const artistsBase = () => (auth.user?.role === 'SALES' ? '/studio/artists' : '/admin/artists');

/** Absolute link for a social handle that may be stored without the scheme. */
export const href = (v) => (!v ? null : /^https?:\/\//i.test(v) ? v : `https://${v}`);

// ── Artist profile form (tattoome-next shared/schemas/people) ──────────────────────────────

/** Payment method labels on the form chips. */
export const PAYMENT_METHOD_LABEL = { Cash: 'Cash', Check: 'Check', CC: 'Credit card', Venmo: 'Venmo', Zelle: 'Zelle', CashApp: 'Cash App', Paypal: 'PayPal', ApplePay: 'Apple Pay', GooglePay: 'Google Pay' };

/** The 13 yes/no amenities with the form's camelCase keys. */
export const FORM_AMENITIES = [
    { key: 'walkInWelcome', label: 'Walk-ins welcome', default: true },
    { key: 'certifiedProfessionals', label: 'Certified professionals', default: true },
    { key: 'consultationAvailable', label: 'Consultation available', default: true },
    { key: 'parking', label: 'Parking', default: true },
    { key: 'airConditioned', label: 'Air conditioned', default: true },
    { key: 'waterAvailable', label: 'Water available', default: true },
    { key: 'coffeeAvailable', label: 'Coffee available', default: true },
    { key: 'maskWorn', label: 'Masks worn', default: true },
    { key: 'vaccinatedStaff', label: 'Vaccinated staff', default: true },
    { key: 'wheelchairAccessible', label: 'Wheelchair accessible', default: true },
    { key: 'bikeParking', label: 'Bike parking', default: true },
    { key: 'wifiAvailable', label: 'Wi-Fi available', default: true },
    { key: 'artistOfTheYear', label: 'Artist of the year', default: false },
];

export const CC_FEE_OPTIONS = [
    { value: '1', label: 'Paid by the shop', hint: 'The shop absorbs card fees.' },
    { value: '2', label: 'Shared by shop percentage', hint: 'Split using the current shop percentage.' },
    { value: '3', label: 'Charged to the artist', hint: 'The artist covers card fees.' },
];

export const DEFAULT_BUSINESS_HOURS = Object.fromEntries(DAYS.map((d) => [d.key, { closed: d.key === 'sunday', from: '09:00', to: '17:00' }]));

/** [code, name]: the form stores the full state name. */
export const US_STATES = [
    ['AL', 'Alabama'], ['AK', 'Alaska'], ['AZ', 'Arizona'], ['AR', 'Arkansas'], ['CA', 'California'], ['CO', 'Colorado'], ['CT', 'Connecticut'],
    ['DE', 'Delaware'], ['DC', 'District of Columbia'], ['FL', 'Florida'], ['GA', 'Georgia'], ['HI', 'Hawaii'], ['ID', 'Idaho'], ['IL', 'Illinois'],
    ['IN', 'Indiana'], ['IA', 'Iowa'], ['KS', 'Kansas'], ['KY', 'Kentucky'], ['LA', 'Louisiana'], ['ME', 'Maine'], ['MD', 'Maryland'],
    ['MA', 'Massachusetts'], ['MI', 'Michigan'], ['MN', 'Minnesota'], ['MS', 'Mississippi'], ['MO', 'Missouri'], ['MT', 'Montana'], ['NE', 'Nebraska'],
    ['NV', 'Nevada'], ['NH', 'New Hampshire'], ['NJ', 'New Jersey'], ['NM', 'New Mexico'], ['NY', 'New York'], ['NC', 'North Carolina'],
    ['ND', 'North Dakota'], ['OH', 'Ohio'], ['OK', 'Oklahoma'], ['OR', 'Oregon'], ['PA', 'Pennsylvania'], ['RI', 'Rhode Island'],
    ['SC', 'South Carolina'], ['SD', 'South Dakota'], ['TN', 'Tennessee'], ['TX', 'Texas'], ['UT', 'Utah'], ['VT', 'Vermont'], ['VA', 'Virginia'],
    ['WA', 'Washington'], ['WV', 'West Virginia'], ['WI', 'Wisconsin'], ['WY', 'Wyoming'],
];

/** 15-minute times in 12-hour form (tattoome-next CLOCK_OPTIONS). */
export const CLOCK_OPTIONS = Array.from({ length: 96 }, (_, i) => {
    const v = `${String(Math.floor(i / 4)).padStart(2, '0')}:${String((i % 4) * 15).padStart(2, '0')}`;
    return { value: v, label: fmtClock(v) };
});

/** Public profile slug (tattoome-next artistSlug). */
export const artistSlug = (username) =>
    String(username ?? '')
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9._-]+/g, '-')
        .replace(/-{2,}/g, '-')
        .replace(/^[-.]+|[-.]+$/g, '');
