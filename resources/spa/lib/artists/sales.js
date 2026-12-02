import { onBeforeUnmount, reactive, watch } from 'vue';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';

/** Sales team actions shared by the list and detail (tattoome-next sales-list / sales-detail). */
export async function signInAsSales(s) {
    const ok = await confirmAction({
        title: `Log in as ${s.name}?`,
        description: "You'll use the app as this sales user until you switch back from the banner at the top.",
        confirmLabel: 'Log in as sales',
        tone: 'primary',
    });
    if (!ok) return null;
    try {
        const res = await api.post(`/sales/${s.id}/impersonate`);
        window.location.assign(res.redirect);
        return res;
    } catch (e) {
        toast.error(e.message);
        return null;
    }
}

/** Resend the set-password link. `detail` uses the detail page's wording. */
export async function resendSalesInvite(s, { detail = false } = {}) {
    const ok = await confirmAction(
        detail
            ? { title: `Resend the invite to ${s.name}?`, description: `${s.email} gets a new email with a link to set their password.`, confirmLabel: 'Send invite', tone: 'primary' }
            : { title: `Resend the set-password link to ${s.name}?`, description: `${s.email} gets a new email with a link to set their password.`, confirmLabel: 'Send link', tone: 'primary' },
    );
    if (!ok) return null;
    try {
        const res = await api.post(`/sales/${s.id}/invite`);
        toast.success(res.message);
        return res;
    } catch (e) {
        toast.error(e.message);
        return null;
    }
}

/**
 * Debounced live availability check (tattoome-next useAvailability → GET /artists/availability).
 * Returns reactive { pending, result: { available, message } | null }.
 */
export function useAvailability(field, source, opts = {}) {
    const state = reactive({ pending: false, result: null });
    const minLen = field === 'email' ? 5 : 3;
    let timer = null;
    let seq = 0;
    watch(source, (raw) => {
        clearTimeout(timer);
        const v = String(raw ?? '').trim();
        const enabled = (opts.enabled?.() ?? true) && v.length >= minLen && (field !== 'email' || v.includes('@'));
        state.result = null;
        state.pending = enabled;
        if (!enabled) return;
        const mine = ++seq;
        timer = setTimeout(async () => {
            try {
                const res = await api.get('/artists/availability', { [field]: v, for: opts.for, excludeId: opts.excludeId });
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

/** Error text to show under the field when taken (the form error wins). */
export const availabilityError = (state) => (state.result && !state.result.available ? (state.result.message ?? 'Not available') : null);
