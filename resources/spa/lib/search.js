import { computed, reactive, ref, watch } from 'vue';
import { api } from './api';
import { auth } from './auth';
import { fmtSmart } from './format';

/**
 * Global search model shared by the header box and the ⌘K dialog (tattoome-next
 * components/search/command-palette.tsx). Data: GET /spa-api/search?q=&scope=.
 */
export const SCOPES = {
    ADMIN: [
        { key: 'all', label: 'All' },
        { key: 'artists', label: 'Artists' },
        { key: 'customers', label: 'Customers' },
        { key: 'appointments', label: 'Appointments' },
        { key: 'quotes', label: 'Quotes' },
        { key: 'payments', label: 'Payments' },
        { key: 'subscriptions', label: 'Subscriptions' },
        { key: 'sales', label: 'Sales' },
        { key: 'requests', label: 'Requests' },
        { key: 'artworks', label: 'Artworks' },
    ],
    SALES: [
        { key: 'all', label: 'All' },
        { key: 'artists', label: 'Artists' },
        { key: 'customers', label: 'Customers' },
        { key: 'appointments', label: 'Appointments' },
        { key: 'quotes', label: 'Quotes' },
        { key: 'payments', label: 'Payments' },
    ],
    ARTIST: [
        { key: 'all', label: 'All' },
        { key: 'customers', label: 'Customers' },
        { key: 'appointments', label: 'Appointments' },
        { key: 'quotes', label: 'Quotes' },
        { key: 'payments', label: 'Payments' },
        { key: 'artworks', label: 'Artworks' },
    ],
    STUDIO_ADMIN: [
        { key: 'all', label: 'All' },
        { key: 'appointments', label: 'Appointments' },
        { key: 'customers', label: 'Walk-ins & customers' },
    ],
    CUSTOMER: [
        { key: 'all', label: 'All' },
        { key: 'quotes', label: 'Quotes' },
        { key: 'appointments', label: 'Appointments' },
    ],
};

export const PLACEHOLDER = {
    ADMIN: 'Search name, email, phone, appointment ID, #invoice…',
    SALES: 'Search artists, customers, bookings, phone…',
    ARTIST: 'Search customers, phone, appointment ID, #quote…',
    STUDIO_ADMIN: 'Search walk-ins, phone, appointment ID…',
    CUSTOMER: 'Search your quotes and appointments…',
};

/** Quick "create" actions; target pages open their create panel on `?new=1`. */
export const CREATE = {
    ADMIN: [
        { label: 'Create artist', to: '/admin/artists/new' },
        { label: 'Add sales user', to: '/admin/sales?new=1' },
        { label: 'Add expense', to: '/admin/expenses?new=1' },
    ],
    SALES: [{ label: 'Create artist', to: '/studio/artists/new' }],
    ARTIST: [
        { label: 'New appointment', to: '/studio/appointments?new=1' },
        { label: 'Add walk-in', to: '/studio/walk-ins/new' },
        { label: 'Record payment', to: '/studio/payments?new=1' },
        { label: 'Add expense', to: '/studio/expenses?new=1' },
        { label: 'Upload artwork', to: '/studio/artworks?new=1' },
    ],
    STUDIO_ADMIN: [
        { label: 'New appointment', to: '/studio/appointments?new=1' },
        { label: 'Add walk-in', to: '/studio/walk-ins/new' },
    ],
    CUSTOMER: [],
};

const RECENT_KEY = 'tm:cmdk-recent';
export function readRecent() {
    try {
        return JSON.parse(localStorage.getItem(RECENT_KEY) ?? '[]');
    } catch {
        return [];
    }
}
export function pushRecent(r) {
    try {
        localStorage.setItem(RECENT_KEY, JSON.stringify([r, ...readRecent().filter((x) => x.to !== r.to)].slice(0, 6)));
    } catch {}
}

const STAMP = /\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2})?(?:\.\d+)?Z?/g;
export const prettySubtitle = (s) => s?.replace(STAMP, (m) => fmtSmart(m.replace(/Z$/, '')));

/** Panel key: role, or STUDIO_ADMIN for the front desk. */
export const navKey = () => (auth.user?.role === 'ARTIST' && auth.user.studioAdmin ? 'STUDIO_ADMIN' : auth.user?.role);

/** Shared open state for the ⌘K dialog and the header box hook. */
export const palette = reactive({ open: false, header: null });
export function openSearch() {
    if (palette.header?.()) return;
    palette.open = true;
}

export function useSearchModel() {
    const key = computed(() => navKey() ?? 'CUSTOMER');
    const q = ref('');
    const scope = ref('all');
    const term = ref('');
    const recent = ref(readRecent());
    const groups = ref([]);
    const fetching = ref(false);
    const fetched = ref(false);
    const scopes = computed(() => SCOPES[key.value] ?? []);
    const cache = new Map();

    let t = null;
    watch(q, (v) => {
        clearTimeout(t);
        t = setTimeout(() => (term.value = v.trim()), 160);
    });

    let seq = 0;
    watch([term, scope], async ([tm, sc]) => {
        if (tm.length < 2) {
            groups.value = [];
            fetched.value = false;
            return;
        }
        const ck = `${sc}|${tm}`;
        if (cache.has(ck)) {
            groups.value = cache.get(ck);
            fetched.value = true;
            return;
        }
        const n = ++seq;
        fetching.value = true;
        try {
            const res = await api.get('/search', { q: tm, scope: sc });
            if (n !== seq) return;
            cache.set(ck, res.groups ?? []);
            groups.value = res.groups ?? [];
            fetched.value = true;
        } catch {
            if (n === seq) {
                groups.value = [];
                fetched.value = true;
            }
        } finally {
            if (n === seq) fetching.value = false;
        }
    });

    const needle = computed(() => q.value.trim().toLowerCase());
    const pages = computed(() => {
        const nav = auth.user?.nav ?? { sections: [], account: [] };
        const all = [...nav.sections.flatMap((s) => s.items.filter((i) => i.to).map((i) => ({ ...i, section: s.title }))), ...(nav.account ?? []).filter((i) => i.to)];
        return needle.value ? all.filter((p) => p.label.toLowerCase().includes(needle.value)).slice(0, 5) : all;
    });
    const creates = computed(() => (CREATE[key.value] ?? []).filter((c) => !needle.value || c.label.toLowerCase().includes(needle.value)));
    const searching = computed(() => term.value.length >= 2);
    const pending = computed(() => searching.value && !fetched.value);
    const loading = computed(() => searching.value && (fetching.value || term.value !== q.value.trim()));
    const noHits = computed(() => searching.value && !fetching.value && fetched.value && groups.value.length === 0 && pages.value.length === 0 && creates.value.length === 0);

    function cycleScope(dir) {
        const i = scopes.value.findIndex((s) => s.key === scope.value);
        scope.value = scopes.value[(i + dir + scopes.value.length) % scopes.value.length].key;
    }
    const refreshRecent = () => (recent.value = readRecent());

    return reactive({ key, q, scope, scopes, term, recent, groups, pages, creates, searching, pending, loading, noHits, cycleScope, refreshRecent, placeholder: computed(() => PLACEHOLDER[key.value]) });
}
