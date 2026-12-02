import { reactive, ref, watch } from 'vue';
import { api } from '@/lib/api';

/**
 * Like useList() (same shape, works with <DataTable :list>), but keeps its page / sort in memory
 * instead of the URL: for a second table inside a detail page.
 */
export function useLocalList(path, { sort = '-id', pageSize = 10 } = {}) {
    const state = reactive({ page: 1, pageSize, sort, q: '', filters: {} });
    const rows = ref([]);
    const meta = ref(null);
    const extra = ref({});
    const loading = ref(true);
    const fetching = ref(false);
    const error = ref(null);

    let seq = 0;
    async function reload() {
        const mine = ++seq;
        fetching.value = true;
        error.value = null;
        try {
            const res = await api.get(typeof path === 'function' ? path() : path, { page: state.page, pageSize: state.pageSize, sort: state.sort });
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
    watch(() => [state.page, state.pageSize, state.sort], reload);
    reload();

    return reactive({
        state, rows, meta, extra, loading, fetching, error, reload,
        setPage: (p) => (state.page = p),
        setPageSize: (s) => {
            state.pageSize = s;
            state.page = 1;
        },
        setSort: (key) => {
            state.sort = state.sort === key ? `-${key}` : key;
            state.page = 1;
        },
    });
}
