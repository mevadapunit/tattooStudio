<script setup>
import { computed } from 'vue';
import { BarChart3 } from 'lucide-vue-next';
import { money, moneyCompact } from '@/lib/utils';
import Skeleton from '@/components/ui/Skeleton.vue';

/** Collected per day / month as stacked bars (artist share, shop share, tips). */
const props = defineProps({ points: { type: Array, default: null }, granularity: { type: String, default: 'month' }, loading: Boolean });
const max = computed(() => Math.max(1, ...(props.points ?? []).map((p) => p.collected + p.tips)));
const label = (b) => {
    const d = new Date(`${b.length === 7 ? `${b}-01` : b}T00:00:00`);
    return props.granularity === 'day' ? d.toLocaleString('en-US', { month: 'short', day: 'numeric' }) : d.toLocaleString('en-US', { month: 'short', year: '2-digit' });
};
const SERIES = [
    { key: 'artist', label: 'Artist share', color: 'var(--chart-1)' },
    { key: 'shop', label: 'Shop share', color: 'var(--chart-2)' },
    { key: 'tips', label: 'Tips', color: 'var(--chart-3)' },
];
</script>

<template>
    <section class="card p-5">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="flex items-center gap-2 text-sm font-semibold"><BarChart3 class="size-4 text-muted-foreground" /> Revenue</h2>
                <slot name="headline" />
            </div>
            <div class="flex flex-wrap gap-3 text-xs text-muted-foreground">
                <span v-for="s in SERIES" :key="s.key" class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm" :style="{ background: s.color }" />{{ s.label }}</span>
            </div>
        </div>
        <Skeleton v-if="loading && !points" class="h-48" />
        <p v-else-if="!points?.length" class="grid h-48 place-items-center text-[13px] text-muted-foreground">No payments in this period.</p>
        <div v-else class="flex h-48 items-end gap-1 overflow-x-auto">
            <div v-for="p in points" :key="p.bucket" class="group flex h-full min-w-3 flex-1 flex-col justify-end" :title="`${label(p.bucket)}: ${money(p.collected)} collected · ${money(p.tips)} tips`">
                <div class="flex flex-col-reverse overflow-hidden rounded-t-sm" :style="{ height: `${((p.collected + p.tips) / max) * 100}%` }">
                    <span v-for="s in SERIES" :key="s.key" :style="{ background: s.color, height: `${p.collected + p.tips ? (p[s.key] / (p.collected + p.tips)) * 100 : 0}%` }" class="block w-full" />
                </div>
                <span class="mt-1 hidden truncate text-center text-[10px] text-muted-foreground sm:block">{{ points.length <= 14 ? label(p.bucket) : '' }}</span>
            </div>
        </div>
        <p v-if="points?.length" class="mt-2 text-right text-[11px] text-muted-foreground">Peak {{ moneyCompact(max) }}</p>
    </section>
</template>
