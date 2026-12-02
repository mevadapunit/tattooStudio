import { onBeforeUnmount, reactive, watch } from 'vue';
import { api } from '@/lib/api';

/**
 * Debounced live availability check (tattoome-next useAvailability): returns a reactive
 * { pending, result: { available, message } | null }. `source` is a getter for the typed value.
 */
export function useAvailability(field, source, { enabled = () => true, base = '/artists' } = {}) {
    const state = reactive({ pending: false, result: null });
    let timer = null;
    let seq = 0;
    const minLen = field === 'email' ? 5 : 3;
    watch(source, (raw) => {
        clearTimeout(timer);
        const value = String(raw ?? '').trim();
        state.result = null;
        if (!enabled() || value.length < minLen || (field === 'email' && !value.includes('@'))) {
            state.pending = false;
            return;
        }
        state.pending = true;
        const mine = ++seq;
        timer = setTimeout(async () => {
            try {
                const res = await api.get(`${base}/availability`, { [field]: value });
                if (mine === seq) state.result = res?.[field] ?? null;
            } catch {
                if (mine === seq) state.result = null;
            } finally {
                if (mine === seq) state.pending = false;
            }
        }, 400);
    });
    onBeforeUnmount(() => clearTimeout(timer));
    return state;
}

export const availabilityError = (s) => (s.result && !s.result.available ? s.result.message ?? 'Not available' : null);

// ── Third-party studio tour links (tattoome-next shared/virtual-tour.ts) ──
const EMBED_HOSTS = ['matterport.com', 'kuula.co', 'momento360.com', 'youtube.com', 'youtube-nocookie.com', 'vimeo.com'];
const onHost = (u, h) => u.hostname === h || u.hostname.endsWith(`.${h}`);
const isGoogleMapsEmbed = (u) => /^(www\.)?google\.com$/.test(u.hostname) && u.pathname.startsWith('/maps/embed');
const isEmbeddableUrl = (u) => u.protocol === 'https:' && (isGoogleMapsEmbed(u) || EMBED_HOSTS.some((h) => onHost(u, h)));

export const TOUR_PROVIDER_LABEL = { matterport: 'Matterport', kuula: 'Kuula', momento360: 'Momento360', google: 'Google Maps', other: 'Website' };

function embedSrc(raw) {
    const v = raw?.trim();
    if (!v) return null;
    const src = /src=["']([^"']+)["']/i.exec(v)?.[1] ?? v;
    try {
        const u = new URL(src);
        return u.protocol === 'https:' ? u.toString() : null;
    } catch {
        return null;
    }
}

function providerOf(u) {
    if (onHost(u, 'matterport.com')) return 'matterport';
    if (onHost(u, 'kuula.co')) return 'kuula';
    if (onHost(u, 'momento360.com')) return 'momento360';
    if (/(^|\.)google\.[a-z.]+$/.test(u.hostname) || u.hostname === 'maps.app.goo.gl' || u.hostname === 'goo.gl') return 'google';
    return 'other';
}

/** Tour link → { url, embed, provider } (Matterport without dollhouse / floor plan, Kuula /share/ player). */
export function virtualTourLink(raw) {
    const src = embedSrc(raw);
    if (!src) return null;
    const u = new URL(src);
    const provider = providerOf(u);
    if (provider === 'matterport') {
        u.searchParams.set('dh', '0');
        u.searchParams.set('fp', '0');
    }
    if (provider === 'kuula') u.pathname = u.pathname.replace(/^\/post\//, '/share/');
    return { url: u.toString(), embed: isEmbeddableUrl(u), provider };
}
