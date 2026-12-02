<script setup>
import { computed, reactive, ref, useSlots, watch } from 'vue';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import EmptyState from '@/components/ui/EmptyState.vue';

/**
 * Client-side table for rows already loaded (tattoome-next LocalDataTable, `bare` inside a Card):
 * search, sort (columns with `sortKey` + `sortValue(row)`) and paging over `rows`.
 * Cell slots are passed through to DataTable (#cell-<key>).
 */
const props = defineProps({
    rows: { type: Array, default: () => [] },
    columns: { type: Array, required: true },
    rowKey: { type: [String, Function], default: 'id' },
    defaultSort: { type: String, default: null },
    pageSize: { type: Number, default: 10 },
    search: { type: Function, default: null },
    searchPlaceholder: { type: String, default: 'Search…' },
    rowTo: { type: Function, default: null },
    rowClass: { type: Function, default: null },
    empty: { type: Object, default: () => ({ title: 'Nothing here yet' }) },
});
const slots = useSlots();
const cellSlots = computed(() => Object.keys(slots).filter((n) => n.startsWith('cell-')));
const q = ref('');

const state = reactive({ page: 1, pageSize: props.pageSize, sort: props.defaultSort ?? '', q: '' });
watch(q, () => (state.page = 1));

const filtered = computed(() => {
    const term = q.value.trim().toLowerCase();
    let out = term && props.search ? props.rows.filter((r) => props.search(r).toLowerCase().includes(term)) : props.rows;
    const col = state.sort ? props.columns.find((c) => c.sortKey === state.sort.replace(/^-/, '')) : null;
    if (col?.sortValue) {
        const dir = state.sort.startsWith('-') ? -1 : 1;
        out = [...out].sort((a, b) => {
            const x = col.sortValue(a);
            const y = col.sortValue(b);
            if (x == null || y == null) return x == null ? (y == null ? 0 : 1) : -1;
            return (typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y), undefined, { numeric: true })) * dir;
        });
    }
    return out;
});
const pageCount = computed(() => Math.max(1, Math.ceil(filtered.value.length / state.pageSize)));
const list = reactive({
    state,
    rows: computed(() => {
        const p = Math.min(state.page, pageCount.value);
        return filtered.value.slice((p - 1) * state.pageSize, p * state.pageSize);
    }),
    meta: computed(() => ({ page: Math.min(state.page, pageCount.value), pageSize: state.pageSize, total: filtered.value.length, lastPage: pageCount.value })),
    loading: false,
    fetching: false,
    error: null,
    reload: () => {},
    setPage: (p) => (state.page = p),
    setPageSize: (s) => {
        state.pageSize = s;
        state.page = 1;
    },
    setSort: (key) => {
        state.sort = state.sort === key ? `-${key}` : state.sort === `-${key}` ? key : `-${key}`;
        state.page = 1;
    },
});
</script>

<template>
    <div>
        <ListToolbar v-if="search" class="px-4 sm:px-5">
            <SearchBox v-model="q" :placeholder="searchPlaceholder" />
        </ListToolbar>
        <div class="[&_.card]:rounded-none [&_.card]:border-0 [&_.card]:border-t [&_.card]:shadow-none">
            <DataTable :list="list" :columns="columns" :row-key="rowKey" :row-to="rowTo" :row-class="rowClass">
                <template v-for="name in cellSlots" :key="name" #[name]="scope"><slot :name="name" v-bind="scope" /></template>
                <template #empty>
                    <EmptyState v-if="q.trim() && rows.length" :title="`No matches for “${q.trim()}”`" body="Try another search." />
                    <EmptyState v-else :icon="empty.icon" :title="empty.title" :body="empty.body ?? null" />
                </template>
            </DataTable>
        </div>
    </div>
</template>
