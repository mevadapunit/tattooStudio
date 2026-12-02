<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowDown, ArrowUp, ChevronsUpDown, SearchX, X } from 'lucide-vue-next';
import Button from '../ui/Button.vue';
import CheckboxBox from '../ui/CheckboxBox.vue';
import EmptyState from '../ui/EmptyState.vue';
import LoadError from '../ui/LoadError.vue';
import Skeleton from '../ui/Skeleton.vue';
import Pagination from './Pagination.vue';

/**
 * Table on md+, stacked cards on phones. Works with useList():
 *   <DataTable :list="list" :columns="cols" :row-to="(r) => `/admin/artists/${r.id}`">
 *     <template #cell-name="{ row }">…</template>          (default cell: row[col.key])
 *     <template #actions="{ row }"><RowMenu>…</RowMenu></template>
 *     <template #empty><EmptyState …/></template>
 *   </DataTable>
 * Without `list`, pass `rows` (+ optional `loading`) for a client-side table.
 * columns: [{ key, label, sortKey?, align?: 'right', class?, primary?: true (phone card title), hideOnMobile? }]
 * Selection: `selectable` + v-model:selected (array of row keys) + <template #bulk="{ keys, clear }">
 * (floating bar with the count, like tattoome-next's bulk actions).
 */
const props = defineProps({
    list: { type: Object, default: null },
    rows: { type: Array, default: null },
    loading: Boolean,
    columns: { type: Array, required: true },
    rowKey: { type: [String, Function], default: 'id' },
    rowTo: { type: Function, default: null },
    emptyTitle: { type: String, default: 'Nothing here yet' },
    emptyBody: { type: String, default: null },
    selectable: Boolean,
    /** Rows look clickable (pointer) without rowTo, e.g. with @row-click. */
    clickable: Boolean,
    rowClass: { type: Function, default: null },
});
const selected = defineModel('selected', { type: Array, default: () => [] });
const emit = defineEmits(['rowClick']);
const router = useRouter();

const data = computed(() => props.list?.rows ?? props.rows ?? []);
const isLoading = computed(() => (props.list ? props.list.loading : props.loading));
const keyOf = (row) => (typeof props.rowKey === 'function' ? props.rowKey(row) : row[props.rowKey]);
const primary = computed(() => props.columns.find((c) => c.primary) ?? props.columns[0]);
const rest = computed(() => props.columns.filter((c) => c !== primary.value && !c.hideOnMobile));
const sort = computed(() => props.list?.state.sort);

const isSel = (row) => selected.value.includes(keyOf(row));
const allKeys = computed(() => data.value.map(keyOf));
const headState = computed(() => {
    const on = allKeys.value.filter((k) => selected.value.includes(k)).length;
    return on && on === allKeys.value.length ? true : on ? 'indeterminate' : false;
});
function toggle(row) {
    const k = keyOf(row);
    selected.value = isSel(row) ? selected.value.filter((x) => x !== k) : [...selected.value, k];
}
function toggleAll(v) {
    const keys = allKeys.value;
    selected.value = v === true ? [...new Set([...selected.value, ...keys])] : selected.value.filter((k) => !keys.includes(k));
}
const clear = () => (selected.value = []);

function open(row, e) {
    if (e?.target?.closest('a,button,input,select,label,[role=menuitem]')) return;
    emit('rowClick', row);
    if (props.rowTo) {
        const to = props.rowTo(row);
        if (to) (e?.metaKey || e?.ctrlKey ? window.open(router.resolve(to).href, '_blank') : router.push(to));
    }
}
const cell = (row, c) => {
    const v = c.key.split('.').reduce((o, k) => o?.[k], row);
    return v === null || v === undefined || v === '' ? '—' : v;
};
</script>

<template>
    <div class="relative">
        <!-- first load -->
        <div v-if="isLoading" class="card overflow-hidden" aria-busy="true">
            <div class="hidden h-10 items-center gap-6 border-b bg-muted/40 px-4 md:flex">
                <Skeleton v-for="c in columns" :key="c.key" class="h-2.5 w-16" />
            </div>
            <div v-for="r in 6" :key="r" class="flex items-center gap-4 border-b px-4 py-3.5 last:border-0" :style="{ opacity: 1 - r * 0.09 }">
                <Skeleton class="size-8 shrink-0 rounded-full" />
                <Skeleton v-for="(c, i) in columns.slice(0, 4)" :key="c.key" :class="['h-3 flex-1', i > 1 && 'hidden md:block']" />
            </div>
        </div>

        <div v-else-if="list?.error" class="card"><LoadError :error="list.error" @retry="list.reload()" /></div>

        <div v-else-if="!data.length" class="card">
            <slot name="empty">
                <EmptyState :icon="list?.state.q ? SearchX : undefined" :title="list?.state.q ? `No results for “${list.state.q}”` : emptyTitle" :body="list?.state.q ? 'Try another search or clear the filters.' : emptyBody" />
            </slot>
        </div>

        <div v-else :class="['card overflow-hidden transition-opacity duration-200', list?.fetching && 'opacity-60']">
            <div v-if="list?.fetching" class="absolute inset-x-0 top-0 z-10 h-0.5 overflow-hidden rounded-t-lg">
                <div class="h-full w-1/3 animate-pulse bg-primary/70" />
            </div>

            <!-- md+: table -->
            <div class="scrollbar-pretty relative hidden overflow-x-auto md:block">
                <table class="w-full text-[13px]">
                    <thead class="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                        <tr>
                            <th v-if="selectable" class="w-10 pl-4"><CheckboxBox :model-value="headState" aria-label="Select all rows" @update:model-value="toggleAll" /></th>
                            <th v-for="c in columns" :key="c.key" scope="col" :class="['h-10 whitespace-nowrap px-4 font-medium', c.align === 'right' && 'text-right', c.class]">
                                <button
                                    v-if="c.sortKey && list"
                                    type="button"
                                    :class="['group inline-flex items-center gap-1 transition-colors hover:text-foreground', (sort === c.sortKey || sort === `-${c.sortKey}`) && 'text-foreground']"
                                    @click="list.setSort(c.sortKey)"
                                >
                                    {{ c.label }}
                                    <ArrowUp v-if="sort === c.sortKey" class="size-3.5" />
                                    <ArrowDown v-else-if="sort === `-${c.sortKey}`" class="size-3.5" />
                                    <ChevronsUpDown v-else class="size-3.5 opacity-0 transition-opacity group-hover:opacity-50" />
                                </button>
                                <template v-else>{{ c.label }}</template>
                            </th>
                            <th v-if="$slots.actions" class="w-12 px-4"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="(row, i) in data"
                            :key="keyOf(row)"
                            :class="['stagger group/row transition-colors hover:bg-row-hover', (rowTo || clickable) && 'cursor-pointer', rowClass?.(row), selectable && isSel(row) && 'bg-primary-soft/40 hover:bg-primary-soft/60']"
                            :style="{ '--i': i }"
                            @click="open(row, $event)"
                        >
                            <td v-if="selectable" class="pl-4" @click.stop><CheckboxBox :model-value="isSel(row)" aria-label="Select row" @update:model-value="toggle(row)" /></td>
                            <td v-for="c in columns" :key="c.key" :class="['h-12 whitespace-nowrap px-4 align-middle', c.align === 'right' && 'tabular text-right', c.class]">
                                <slot :name="`cell-${c.key}`" :row="row" :value="cell(row, c)">{{ cell(row, c) }}</slot>
                            </td>
                            <td v-if="$slots.actions" class="px-3 text-right" @click.stop><slot name="actions" :row="row" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- phones: cards -->
            <ul class="divide-y md:hidden">
                <li v-for="(row, i) in data" :key="keyOf(row)" :class="['stagger p-4', (rowTo || clickable) && 'cursor-pointer active:bg-muted/50', rowClass?.(row), selectable && isSel(row) && 'bg-primary-soft/40']" :style="{ '--i': i }" @click="open(row, $event)">
                    <div class="space-y-1.5">
                        <div class="flex items-start justify-between gap-3">
                            <span v-if="selectable" class="pt-0.5" @click.stop><CheckboxBox :model-value="isSel(row)" aria-label="Select row" @update:model-value="toggle(row)" /></span>
                            <div class="min-w-0 flex-1 break-words text-sm font-medium">
                                <slot :name="`cell-${primary.key}`" :row="row" :value="cell(row, primary)">{{ cell(row, primary) }}</slot>
                            </div>
                            <div v-if="$slots.actions" class="-mr-2 -mt-1 shrink-0" @click.stop><slot name="actions" :row="row" /></div>
                        </div>
                        <div v-for="c in rest" :key="c.key" class="flex items-center justify-between gap-3 text-[13px]">
                            <span class="text-muted-foreground">{{ c.label }}</span>
                            <span class="min-w-0 break-words text-right"><slot :name="`cell-${c.key}`" :row="row" :value="cell(row, c)">{{ cell(row, c) }}</slot></span>
                        </div>
                    </div>
                </li>
            </ul>

            <Pagination v-if="list?.meta && list.meta.total > 0" :meta="list.meta" @page="list.setPage" @page-size="list.setPageSize" />
        </div>

        <!-- Bulk actions -->
        <div v-if="selectable && selected.length && $slots.bulk" class="fixed inset-x-0 bottom-20 z-40 flex justify-center px-4 lg:bottom-6">
            <div class="flex animate-rise items-center gap-2 rounded-xl border-2 border-accent bg-popover py-1.5 pl-2 pr-1.5 shadow-[0_0_0_4px_color-mix(in_oklch,var(--accent)_18%,transparent),var(--shadow-pop)]">
                <span class="flex items-center gap-1.5 text-[13px] font-medium">
                    <span class="tabular grid h-6 min-w-6 place-items-center rounded-md bg-accent px-1.5 text-xs font-semibold text-accent-foreground">{{ selected.length }}</span> selected
                </span>
                <span class="mx-1 h-5 w-px bg-border" />
                <slot name="bulk" :keys="selected" :clear="clear" />
                <Button variant="ghost" size="icon-sm" aria-label="Clear selection" @click="clear"><X /></Button>
            </div>
        </div>
    </div>
</template>
