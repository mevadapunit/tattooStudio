<script setup>
import { computed } from 'vue';
import { Check } from 'lucide-vue-next';
import Skeleton from '@/components/ui/Skeleton.vue';
import { perMonth, planIcon } from './billing';

/**
 * Plan cards: current plan ringed, top features listed (what each plan adds over the cheaper one).
 * Slots: action({ plan }), footer({ plan }).
 */
const props = defineProps({
    plans: { type: Array, default: () => [] },
    sections: { type: Array, default: () => [] },
    currentId: { type: Number, default: null },
    loading: Boolean,
    maxFeatures: { type: Number, default: 6 },
});

const highlights = computed(() => {
    const all = props.sections.flatMap((s) => s.features);
    const map = new Map();
    props.plans.forEach((p, i) => {
        const prev = i > 0 ? props.plans[i - 1] : null;
        const own = all.filter((f) => f.values[p.id]);
        const extra = prev ? own.filter((f) => !f.values[prev.id]) : own;
        map.set(p.id, { inherits: prev && extra.length < own.length ? prev.name : null, items: (extra.length ? extra : own).slice(0, props.maxFeatures) });
    });
    return map;
});
const popular = computed(() => props.plans.find((p) => p.name.toLowerCase() === 'premium')?.id);
const cols = computed(() => (props.plans.length >= 4 ? 'xl:grid-cols-4' : props.plans.length === 3 ? 'lg:grid-cols-3' : ''));
</script>

<template>
    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="i in 4" :key="i" class="card space-y-4 p-5">
            <Skeleton class="size-10 rounded-lg" />
            <Skeleton class="h-4 w-24" />
            <Skeleton class="h-8 w-28" />
            <Skeleton class="h-3 w-full" />
            <div class="space-y-2 pt-2"><Skeleton v-for="j in 4" :key="j" class="h-3 w-4/5" /></div>
            <Skeleton class="h-9 w-full" />
        </div>
    </div>
    <div v-else :class="['grid gap-4 sm:grid-cols-2', cols]">
        <div
            v-for="(p, i) in plans"
            :key="p.id"
            :style="{ '--i': i }"
            :class="[
                'card stagger relative flex flex-col p-5 transition-shadow hover:shadow-[var(--shadow-pop)]',
                p.id === currentId && 'ring-2 ring-primary',
                p.id !== currentId && p.id === popular && 'ring-1 ring-accent/40',
            ]"
        >
            <span v-if="p.id === currentId" class="absolute -top-2.5 left-5 rounded-full bg-primary px-2 py-0.5 text-[11px] font-semibold text-primary-foreground shadow-sm">Current plan</span>
            <span v-else-if="p.id === popular" class="absolute -top-2.5 left-5 rounded-full bg-accent px-2 py-0.5 text-[11px] font-semibold text-accent-foreground shadow-sm">Most popular</span>

            <div :class="['grid size-10 place-items-center rounded-lg border', p.id === currentId ? 'border-primary/30 bg-primary-soft text-primary' : 'bg-muted/50 text-foreground/80']">
                <component :is="planIcon(p.name, p.price)" class="size-5" />
            </div>
            <h3 class="mt-4 text-[15px] font-semibold">{{ p.name }}</h3>
            <div class="mt-1 flex items-baseline gap-1">
                <span class="tabular text-3xl font-semibold tracking-tight">{{ perMonth(p.price) }}</span>
                <span v-if="p.price > 0" class="text-sm text-muted-foreground">/ month</span>
            </div>
            <p class="mt-2 min-h-10 text-[13px] text-muted-foreground">{{ p.description || (p.price > 0 ? 'Billed monthly by ACH bank debit.' : 'Free forever with core tools.') }}</p>

            <ul class="mt-4 flex-1 space-y-2 border-t pt-4 text-[13px]">
                <li v-if="highlights.get(p.id)?.inherits" class="font-medium text-foreground/90">Everything in {{ highlights.get(p.id).inherits }}, plus:</li>
                <li v-for="f in highlights.get(p.id)?.items ?? []" :key="f.id" class="flex gap-2">
                    <Check class="mt-0.5 size-4 shrink-0 text-success" :stroke-width="2.5" />
                    <span>{{ f.name }}<span v-if="f.note" class="text-muted-foreground"> · {{ f.note }}</span></span>
                </li>
                <li v-if="!highlights.get(p.id)?.items.length" class="text-muted-foreground">Core features</li>
            </ul>
            <div v-if="$slots.action" class="mt-5"><slot name="action" :plan="p" /></div>
            <slot name="footer" :plan="p" />
        </div>
    </div>
</template>
