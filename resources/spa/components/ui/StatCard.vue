<script setup>
import { ArrowDownRight, ArrowUpRight } from 'lucide-vue-next';
import Skeleton from './Skeleton.vue';

/** KPI tile with an optional period-over-period delta. */
defineProps({
    label: { type: String, default: '' },
    value: { type: [String, Number], default: null },
    hint: { type: String, default: null },
    delta: { type: Number, default: null },
    icon: { type: [Object, Function], default: null },
    loading: Boolean,
});
</script>

<template>
    <div class="card card-hover stagger p-4">
        <div class="flex items-center justify-between gap-2">
            <p class="truncate text-[13px] font-medium text-muted-foreground">{{ label }}</p>
            <component :is="icon" v-if="icon" class="size-4 shrink-0 text-muted-foreground/70" />
        </div>
        <Skeleton v-if="loading" class="mt-2.5 h-7 w-24" />
        <div v-else class="mt-1.5 flex flex-wrap items-baseline gap-x-2">
            <p class="tabular text-2xl font-semibold tracking-tight"><slot name="value">{{ value }}</slot></p>
            <span v-if="delta != null && Number.isFinite(delta)" :class="['inline-flex items-center text-xs font-semibold', delta >= 0 ? 'text-success' : 'text-danger']">
                <ArrowUpRight v-if="delta >= 0" class="size-3.5" />
                <ArrowDownRight v-else class="size-3.5" />
                {{ Math.abs(delta).toFixed(1) }}%
            </span>
        </div>
        <p v-if="(hint || $slots.hint) && !loading" class="mt-1 truncate text-xs text-muted-foreground"><slot name="hint">{{ hint }}</slot></p>
        <slot />
    </div>
</template>
