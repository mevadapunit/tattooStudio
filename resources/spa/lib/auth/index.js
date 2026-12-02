import { onBeforeUnmount, ref, watch } from 'vue';
import { BriefcaseBusiness, Palette, ShieldCheck, Store, UserRound } from 'lucide-vue-next';
import { auth } from '@/lib/auth.js';

/** Login choices, same order as the legacy "Log In with" screen (tattoome-next components/auth/roles.ts). */
export const ROLE_OPTIONS = [
    { slug: 'admin', role: 'ADMIN', title: 'Admin Login', description: 'Main account: artists, subscriptions, payments and content', icon: ShieldCheck, tint: 'bg-ink text-ink-foreground' },
    { slug: 'sales', role: 'SALES', title: 'Sales Login', description: 'Sales team: onboard and support your artists', icon: BriefcaseBusiness, tint: 'bg-accent-soft text-accent' },
    {
        slug: 'artist',
        role: 'ARTIST',
        title: 'Artist Login',
        description: 'Tattoo artists: bookings, quotes, payments and portfolio',
        icon: Palette,
        tint: 'bg-primary-soft text-primary',
        signup: { label: "Don't have an artist account?", cta: 'Request one', to: '/join-as-artist' },
    },
    { slug: 'studio', role: 'ARTIST', studioAdmin: true, title: 'Studio Admin Login', description: "Receptionist for an artist's studio: walk-ins and appointments", icon: Store, tint: 'bg-muted text-foreground' },
    {
        slug: 'customer',
        role: 'CUSTOMER',
        title: 'Customer Login',
        description: 'Clients: your quotes, appointments and invoices',
        icon: UserRound,
        tint: 'bg-success-soft text-success',
        signup: { label: 'New to TattooMe?', cta: 'Create an account', to: '/register' },
    },
];
export const roleBySlug = (slug) => ROLE_OPTIONS.find((r) => r.slug === slug) ?? null;

export const ROLE_HOME = { ADMIN: '/admin', SALES: '/studio', ARTIST: '/studio', CUSTOMER: '/account' };
export const ROLE_LABEL = { ADMIN: 'Admin', SALES: 'Sales', ARTIST: 'Artist', CUSTOMER: 'Customer' };

/** Legal pages (tattoome-next LEGAL_LINKS). */
export const LEGAL_LINKS = { privacy: '/privacy-policy-3', terms: '/privacy-policy-3', artistTerms: '/user-terms-and-conditions', deposit: '/deposit-policy' };

/** Only same-site relative redirects. */
export const safeNext = (v) => (typeof v === 'string' && v.startsWith('/') && !v.startsWith('//') ? v : null);

export const mmss = (s) => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;

export const maskEmail = (e = '') => e.replace(/^(.{2})[^@]*(@.*)$/, (_, a, b) => `${a}•••${b}`);

/** Email handed between auth screens in sessionStorage, never in the URL (tattoome-next lib/auth-email). */
const EMAIL_KEY = 'tm:auth-email';
export function passEmail(email) {
    try {
        if (email) sessionStorage.setItem(EMAIL_KEY, email);
    } catch {
        /* storage blocked */
    }
}
export function peekEmail() {
    try {
        return sessionStorage.getItem(EMAIL_KEY) ?? '';
    } catch {
        return '';
    }
}
export function takeEmail() {
    const v = peekEmail();
    try {
        sessionStorage.removeItem(EMAIL_KEY);
    } catch {
        /* ignore */
    }
    return v;
}

/** Seconds left until `until` (ms epoch ref), ticking every second. */
export function useCountdown(until) {
    const left = ref(0);
    let t = null;
    const calc = () => (until.value ? Math.max(0, Math.ceil((until.value - Date.now()) / 1000)) : 0);
    watch(
        until,
        () => {
            clearInterval(t);
            left.value = calc();
            if (!until.value) return;
            t = setInterval(() => {
                left.value = calc();
                if (left.value <= 0) clearInterval(t);
            }, 1000);
        },
        { immediate: true },
    );
    onBeforeUnmount(() => clearInterval(t));
    return left;
}

/** Signed-in user after login / verification / settings changes. */
export function setUser(user) {
    auth.user = user;
    auth.loaded = true;
}

/** Field messages from an ApiError: Laravel 422 `fields`, or our `{ error: { meta: { fields } } }`. */
export const errorFields = (e) => ({ ...(e?.meta?.fields ?? {}), ...(e?.fields ?? {}) });

/** "Chrome on Windows" + phone or not, from a user agent. */
export function describeAgent(ua) {
    if (!ua) return { label: 'Unknown device', mobile: false };
    const browser = /Edg\//.test(ua) ? 'Edge' : /Chrome\//.test(ua) ? 'Chrome' : /Firefox\//.test(ua) ? 'Firefox' : /Safari\//.test(ua) ? 'Safari' : /curl/i.test(ua) ? 'API client' : 'Browser';
    const os = /iPhone|iPad/.test(ua) ? 'iOS' : /Android/.test(ua) ? 'Android' : /Mac OS X/.test(ua) ? 'macOS' : /Windows/.test(ua) ? 'Windows' : /Linux/.test(ua) ? 'Linux' : '';
    return { label: os ? `${browser} on ${os}` : browser, mobile: /iPhone|Android|Mobile/.test(ua) };
}

export async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
    }
}

/** "Email me a code" for the signed-in owner (settings), with a resend countdown. */
export function useEmailCode(apiPost, toastSuccess) {
    const sentTo = ref(null);
    const until = ref(null);
    const sending = ref(false);
    const left = useCountdown(until);
    async function send() {
        sending.value = true;
        try {
            const r = await apiPost('/auth/2fa/email/send');
            sentTo.value = r.sentTo;
            until.value = Date.now() + r.resendIn * 1000;
            toastSuccess(`Code sent to ${r.sentTo}`);
            return null;
        } catch (e) {
            if (e?.code === 'RATE_LIMITED' && e.meta?.retryAfter) until.value = Date.now() + e.meta.retryAfter * 1000;
            return e?.message ?? "Couldn't send the code. Please try again.";
        } finally {
            sending.value = false;
        }
    }
    return { sentTo, left, sending, send };
}
