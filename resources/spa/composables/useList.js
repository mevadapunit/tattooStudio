import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/lib/api';

/**
 * Server-side list state synced to the URL (?page, pageSize, sort, q and your filters), plus the fetch.
 *
 *   const list = useList('/appointments', { sort: '-start', filters: { status: 'all', artistId: '' } });
 *   list.rows, list.meta, list.loading (first load), list.fetching, list.error, list.reload()
 *   list.state.q / list.state.filters.status = 'x'  → refetches (page resets to 1)
 *   <DataTable :list="list" …/> wires paging and sorting.
 *
 * Empty or "all" filter values are not sent. The API answers { data, meta: { page, pageSize, total, lastPage } }.
 */
export function useList(path, { sort = '-id', pageSize = 20, filters = {}, params = null } = {}) {
    const route = useRoute();
    const router = useRouter();
    const q = route.query;

    const state = reactive({
        page: Number(q.page) || 1,
        pageSize: Number(q.pageSize) || pageSize,
        sort: q.sort ?? sort,
        q: q.q ?? '',
        filters: Object.fromEntries(Object.entries(filters).map(([k, v]) => [k, q[k] ?? v])),
    });

    const rows = ref([]);
    const meta = ref(null);
    const extra = ref({});
    const loading = ref(true);
    const fetching = ref(false);
    const error = ref(null);

    const query = computed(() => {
        const out = { page: state.page, pageSize: state.pageSize, sort: state.sort };
        if (state.q.trim()) out.q = state.q.trim();
        for (const [k, v] of Object.entries(state.filters)) if (v !== '' && v !== null && v !== undefined && v !== 'all') out[k] = v;
        return { ...out, ...(typeof params === 'function' ? params() : params ?? {}) };
    });

    let seq = 0;
    async function reload() {
        const mine = ++seq;
        fetching.value = true;
        error.value = null;
        try {
            const res = await api.get(typeof path === 'function' ? path() : path, query.value);
            if (mine !== seq) return;
            rows.value = res.data ?? [];
            meta.value = res.meta ?? null;
            const { data: _d, meta: _m, ...rest } = res;
            extra.value = rest;
        } catch (e) {
            if (mine === seq) error.value = e;
        } finally {
            if (mine === seq) {
                fetching.value = false;
                loading.value = false;
            }
        }
    }

    // Keep the URL in step (replace, so Back leaves the list instead of undoing filters).
    function syncUrl() {
        const next = { ...route.query };
        const defaults = { page: 1, pageSize, sort, q: '', ...filters };
        const values = { page: state.page, pageSize: state.pageSize, sort: state.sort, q: state.q, ...state.filters };
        for (const [k, v] of Object.entries(values)) {
            if (String(v ?? '') === String(defaults[k] ?? '')) delete next[k];
            else next[k] = String(v);
        }
        router.replace({ query: next }).catch(() => {});
    }

    let qTimer = null;
    watch(() => state.q, () => {
        clearTimeout(qTimer);
        qTimer = setTimeout(() => {
            state.page = 1;
            syncUrl();
            reload();
        }, 300);
    });
    watch(() => JSON.stringify(state.filters), () => {
        state.page = 1;
        syncUrl();
        reload();
    });
    watch(() => [state.page, state.pageSize, state.sort], () => {
        syncUrl();
        reload();
    });

    reload();

    return reactive({ state, rows, meta, extra, loading, fetching, error, query, reload,
        setPage: (p) => (state.page = p),
        setPageSize: (s) => { state.pageSize = s; state.page = 1; },
        setSort: (key) => (state.sort = state.sort === key ? `-${key}` : state.sort === `-${key}` ? key : `-${key}`),
    });
}
