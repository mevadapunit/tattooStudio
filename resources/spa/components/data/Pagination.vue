<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({ meta: { type: Object, required: true } });
const emit = defineEmits(['page', 'pageSize']);
const from = computed(() => (props.meta.total ? (props.meta.page - 1) * props.meta.pageSize + 1 : 0));
const to = computed(() => Math.min(props.meta.total, props.meta.page * props.meta.pageSize));
const pages = computed(() => {
    const { page, lastPage } = props.meta;
    const set = new Set([1, lastPage, page - 1, page, page + 1].filter((p) => p >= 1 && p <= lastPage));
    const list = [...set].sort((a, b) => a - b);
    return list.flatMap((p, i) => (i && p - list[i - 1] > 1 ? ['…', p] : [p]));
});
const btn = 'grid h-8 min-w-8 place-items-center rounded-md px-2 tabular transition-colors disabled:pointer-events-none disabled:opacity-40';
</script>

<template>
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-[13px]" aria-label="Pagination">
        <div class="flex items-center gap-3 text-muted-foreground">
            <span>
                <span class="tabular font-medium text-foreground">{{ from.toLocaleString() }}</span>–<span class="tabular font-medium text-foreground">{{ to.toLocaleString() }}</span>
                of <span class="tabular font-medium text-foreground">{{ meta.total.toLocaleString() }}</span>
            </span>
            <select
                :value="meta.pageSize"
                class="hidden h-8 rounded-md border bg-card px-2 text-[13px] sm:block"
                aria-label="Rows per page"
                @change="emit('pageSize', Number($event.target.value))"
            >
                <option v-for="n in [10, 20, 50, 100]" :key="n" :value="n">{{ n }} / page</option>
            </select>
        </div>
        <div class="flex items-center gap-1">
            <button type="button" :class="[btn, 'hover:bg-muted']" :disabled="meta.page <= 1" aria-label="Previous page" @click="emit('page', meta.page - 1)"><ChevronLeft class="size-4" /></button>
            <div class="hidden items-center gap-1 sm:flex">
                <template v-for="(p, i) in pages" :key="i">
                    <span v-if="p === '…'" class="w-6 text-center text-muted-foreground">…</span>
                    <button v-else type="button" :aria-current="p === meta.page ? 'page' : undefined" :class="[btn, p === meta.page ? 'bg-primary text-primary-foreground' : 'hover:bg-muted']" @click="emit('page', p)">{{ p }}</button>
                </template>
            </div>
            <span class="tabular px-2 text-muted-foreground sm:hidden">{{ meta.page }} / {{ meta.lastPage }}</span>
            <button type="button" :class="[btn, 'hover:bg-muted']" :disabled="meta.page >= meta.lastPage" aria-label="Next page" @click="emit('page', meta.page + 1)"><ChevronRight class="size-4" /></button>
        </div>
    </nav>
</template>
