import { ref, watchEffect } from 'vue';
import { fetchSitePage } from './store';
import { applySiteMeta } from './meta';

// App pages (contact, artist locator…): their banner, SEO and page texts come from Admin › Site pages
// (tattoome-next lib/site-pages.ts appPageHero / appPageFields). Built-in texts are the defaults.

const POLICY_HTML = [
    ['Deposit Policy:', [
        'Booked appointments may require a deposit to reserve the appointment time and allow the artists to complete drawings.',
        "Deposits may be non-refundable for no shows or multiple cancellations. They may be transferred where applicable, at the artist and the shop's discretion.",
        'Your deposit comes off the cost of your tattoo session.',
    ]],
    ['Deposit Amounts:', ['For multiple hour pieces, the price of the deposit is typically between $50-$200, depending on the length of appointment. For pieces 1 hour or less, the deposit is around $50.00.']],
    ['Rescheduling and Cancellation:', [
        'Rescheduling and cancellation must be made at least 48 hours prior to the appointment. If this threshold is not met, you may lose your deposit.',
        'If your artist must reschedule your appointment, your deposit will be retained for the rescheduled appointment.',
        'Only one (1) rescheduled appointment by you is permitted before the deposit is in jeopardy of being forfeited.',
    ]],
    ['Design Policy:', [
        'All drawings will be prepared for and shown on the day of the appointment.',
        'Your first drawing is included with the appointment and may be revised with small changes.',
        'Re-designs, new drawings, and substantial changes to the design may cost extra and are subject to rescheduling the appointment. This fee will not count toward the total cost of your tattoo.',
    ]],
    ['Age Policy:', ['Individuals under the age of 18 will need to have the Under 18 Tattoo Consent and Release Waiver form signed by both parents/guardians before or on the day of the tattoo.']],
]
    .map(([t, items]) => `<h2>${t}</h2><ul>${items.map((i) => `<li>${i}</li>`).join('')}</ul>`)
    .join('');

/** Editable texts and images inside the app's public pages (packages/shared app-page-fields.ts). */
export const APP_PAGE_FIELDS = {
    'contact-us': [
        { key: 'heading', label: 'Form heading', type: 'text', default: 'Get In Touch With Us' },
        { key: 'intro', label: 'Text above the form', type: 'rich', default: "We'd love to hear from you! Whether you have a question about our services, need help with a booking, or just want to say hello, we're here to help." },
        { key: 'cardImage', label: 'Form card background', type: 'image', default: '/spa/brand/legacy/contact-form-bg.png', hint: 'The photo on the right of the form card.' },
        { key: 'address', label: 'Address', type: 'text', default: '623 W PCH, Long Beach, CA 90806', hint: 'Also used for the map.' },
        { key: 'email', label: 'Email', type: 'text', default: 'info@tattoome.net' },
        { key: 'phone', label: 'Phone', type: 'text', default: '951-415-5054' },
        { key: 'mapTitle', label: 'Map heading', type: 'text', default: 'Our Location' },
        { key: 'facebook', label: 'Facebook link', type: 'url', default: 'https://www.facebook.com/profile.php?id=61573123924891' },
        { key: 'instagram', label: 'Instagram link', type: 'url', default: 'https://www.instagram.com/tattoome_app/' },
        { key: 'youtube', label: 'YouTube link', type: 'url', default: 'https://www.youtube.com/@TattooMeApp' },
        { key: 'tiktok', label: 'TikTok link', type: 'url', default: 'https://www.tiktok.com/@tattoome_app' },
    ],
    'advertise-here': [
        { key: 'heading', label: 'Form heading', type: 'text', default: 'Submit Your Advertisement' },
        { key: 'intro', label: 'Text above the form', type: 'rich', default: 'Complete the form below to showcase your brand to our audience.' },
    ],
    'convention-form': [
        { key: 'heading', label: 'Form heading', type: 'text', default: 'Submit New Event' },
        { key: 'intro', label: 'Text above the form', type: 'rich', default: 'Fill out the form below to promote your tattoo convention.' },
    ],
    'cancel-appointment-policy': [{ key: 'policy', label: 'Policy text', type: 'rich', default: POLICY_HTML, hint: 'Headings (Heading 2) and bullet lists keep the page\'s style.' }],
};

/** A page's field values: saved ones, the defaults for the rest. */
export function appFieldValues(path, saved) {
    const out = {};
    for (const f of APP_PAGE_FIELDS[path] ?? []) {
        const v = saved?.[f.key];
        out[f.key] = typeof v === 'string' && v.trim() ? v : f.default;
    }
    return out;
}

/**
 * For an app page component: `const { hero, fields, page } = useAppPage('contact-us', { title, description })`.
 * hero: the saved banner (null until loaded / when none) · fields: texts with defaults · also sets the page's SEO tags.
 */
export function useAppPage(path, fallback = {}) {
    const page = ref(null);
    const hero = ref(null);
    const fields = ref(appFieldValues(path, null));
    const loaded = ref(false);
    watchEffect(() => {
        const p = typeof path === 'function' ? path() : path;
        fetchSitePage(p)
            .then((res) => {
                if (res?.redirect) return;
                page.value = res;
                hero.value = res.hero ?? null;
                fields.value = appFieldValues(p, res.fields);
                applySiteMeta(res, { path: p, ...fallback });
            })
            .catch(() => applySiteMeta(null, { path: p, ...fallback }))
            .finally(() => (loaded.value = true));
    });
    return { page, hero, fields, loaded };
}
