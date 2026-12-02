<script setup>
import { computed, ref } from 'vue';
import { endOfMonth, endOfYear, format, startOfMonth, startOfYear, subDays, subMonths } from 'date-fns';
import { CalendarDays, ChevronDown, X } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { isoDay } from '@/lib/format';
import Button from './Button.vue';
import Calendar from './Calendar.vue';
import Popover from './Popover.vue';

/**
 * Range filter with presets (tattoome-next DateRangePicker), for list toolbars and reports.
 * v-model is { from?: "yyyy-MM-dd", to?: "yyyy-MM-dd" }.
 */
const model = defineModel({ type: Object, default: () => ({}) });
const props = defineProps({ placeholder: { type: String, default: 'Date' }, class: { type: [String, Array, Object], default: null } });
const open = ref(false);
const parse = (v) => {
    if (!v) return undefined;
    const [y, m, d] = String(v).slice(0, 10).split('-').map(Number);
    return new Date(y, m - 1, d);
};
const from = computed(() => parse(model.value?.from));
const to = computed(() => parse(model.value?.to));
const draft = ref(undefined);
const label = computed(() =>
    from.value ? (to.value && isoDay(to.value) !== isoDay(from.value) ? `${format(from.value, 'MMM d')} – ${format(to.value, 'MMM d, yyyy')}` : format(from.value, 'MMM d, yyyy')) : props.placeholder,
);
const PRESETS = [
    { label: 'Today', range: () => [new Date(), new Date()] },
    { label: 'Last 7 days', range: () => [subDays(new Date(), 6), new Date()] },
    { label: 'Last 30 days', range: () => [subDays(new Date(), 29), new Date()] },
    { label: 'This month', range: () => [startOfMonth(new Date()), endOfMonth(new Date())] },
    { label: 'Last month', range: () => [startOfMonth(subMonths(new Date(), 1)), endOfMonth(subMonths(new Date(), 1))] },
    { label: 'Last 3 months', range: () => [startOfMonth(subMonths(new Date(), 2)), new Date()] },
    { label: 'This year', range: () => [startOfYear(new Date()), endOfYear(new Date())] },
    { label: 'All time', range: () => null },
];
const wide = typeof window !== 'undefined' && window.innerWidth >= 768;
function onOpen(v) {
    open.value = v;
    if (v) draft.value = from.value ? { from: from.value, to: to.value } : undefined;
}
function preset(p) {
    const r = p.range();
    model.value = r ? { from: isoDay(r[0]), to: isoDay(r[1]) } : {};
    open.value = false;
}
function apply() {
    model.value = draft.value?.from ? { from: isoDay(draft.value.from), to: isoDay(draft.value.to ?? draft.value.from) } : {};
    open.value = false;
}
</script>

<template>
    <Popover :open="open" class="p-0" @update:open="onOpen">
        <template #trigger>
            <Button variant="outline" size="sm" :class="cn('justify-start border-dashed', from && 'border-solid', props.class)">
                <CalendarDays class="text-muted-foreground" />
                <span :class="from ? 'text-foreground' : 'text-muted-foreground'">{{ label }}</span>
                <span v-if="from" role="button" tabindex="-1" aria-label="Clear dates" class="-mr-1 grid size-5 place-items-center rounded text-muted-foreground hover:bg-muted" @click.stop="model = {}">
                    <X class="size-3" />
                </span>
                <ChevronDown v-else class="text-muted-foreground" />
            </Button>
        </template>
        <div class="flex flex-col sm:flex-row">
            <div class="scrollbar-none flex w-0 min-w-full gap-1 overflow-x-auto border-b p-2 sm:w-36 sm:min-w-0 sm:flex-col sm:border-b-0 sm:border-r">
                <button v-for="p in PRESETS" :key="p.label" type="button" class="shrink-0 rounded-md px-2 py-1.5 text-left text-[13px] hover:bg-muted" @click="preset(p)">{{ p.label }}</button>
            </div>
            <div class="p-3">
                <Calendar v-model="draft" mode="range" :number-of-months="wide ? 2 : 1" :default-month="draft?.from ?? subMonths(new Date(), 1)" />
                <div class="mt-3 flex items-center justify-end gap-2 border-t pt-3">
                    <Button variant="ghost" size="sm" @click="open = false">Cancel</Button>
                    <Button size="sm" :disabled="!draft?.from" @click="apply">Apply</Button>
                </div>
            </div>
        </div>
    </Popover>
</template>
