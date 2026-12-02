import { computed, reactive, watch } from 'vue';

/**
 * Client-side list with the useList() shape, so <DataTable :list> can sort, search and page rows
 * the API returned in one go (tattoome-next LocalDataTable).
 *   const list = useLocalList(() => d.value?.payments, { sort: '-date', sortValues: { date: (r) => r.date }, search: (r) => r.planName });
 */
export function useLocalList(source, { sort = '', pageSize = 10, sortValues = {}, search = null, loading = () => false } = {}) {
    const state = reactive({ page: 1, pageSize, sort, q: '', filters: {} });
    const all = computed(() => {
        let rows = [...(source() ?? [])];
        const q = state.q.trim().toLowerCase();
        if (q && search) rows = rows.filter((r) => String(search(r) ?? '').toLowerCase().includes(q));
        const key = state.sort.replace(/^-/, '');
        const get = sortValues[key];
        if (get) {
            const dir = state.sort.startsWith('-') ? -1 : 1;
            rows.sort((a, b) => {
                const x = get(a);
                const y = get(b);
                return (x > y ? 1 : x < y ? -1 : 0) * dir;
            });
        }
        return rows;
    });
    watch(() => [state.q, state.pageSize], () => (state.page = 1));
    const meta = computed(() => ({ page: state.page, pageSize: state.pageSize, total: all.value.length, lastPage: Math.max(1, Math.ceil(all.value.length / state.pageSize)) }));
    const rows = computed(() => all.value.slice((state.page - 1) * state.pageSize, state.page * state.pageSize));

    return reactive({
        state,
        rows,
        meta,
        extra: {},
        loading: computed(loading),
        fetching: false,
        error: null,
        reload: () => {},
        setPage: (p) => (state.page = p),
        setPageSize: (s) => {
            state.pageSize = s;
            state.page = 1;
        },
        setSort: (key) => (state.sort = state.sort === key ? `-${key}` : state.sort === `-${key}` ? key : `-${key}`),
    });
}
