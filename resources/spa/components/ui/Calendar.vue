<script setup>
import { computed, ref, watch } from 'vue';
import { addDays, addMonths, endOfMonth, format, isAfter, isBefore, isSameDay, isSameMonth, startOfDay, startOfMonth, startOfWeek } from 'date-fns';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import Select from './Select.vue';

/**
 * Month calendar in the look of tattoome-next's DayPicker (ui/date-picker).
 * mode "single": v-model is a Date (or null). mode "range": v-model is { from?: Date, to?: Date }.
 * `numberOfMonths` side by side, `min` / `max` limit the days, `dropdowns` shows month + year lists.
 */
const model = defineModel({ type: [Date, Object, null], default: null });
const props = defineProps({
    mode: { type: String, default: 'single' },
    numberOfMonths: { type: Number, default: 1 },
    min: { type: Date, default: null },
    max: { type: Date, default: null },
    defaultMonth: { type: Date, default: null },
    dropdowns: Boolean,
    startYear: { type: Number, default: 1930 },
    endYear: { type: Number, default: () => new Date().getFullYear() + 3 },
});
const emit = defineEmits(['select']);

const sel = computed(() => (props.mode === 'range' ? model.value ?? {} : { from: model.value }));
const month = ref(startOfMonth(props.defaultMonth ?? sel.value.from ?? new Date()));
watch(
    () => props.defaultMonth,
    (m) => m && (month.value = startOfMonth(m)),
);

const months = computed(() => Array.from({ length: props.numberOfMonths }, (_, i) => addMonths(month.value, i)));
const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
function weeks(m) {
    const end = endOfMonth(m);
    const out = [];
    for (let w = startOfWeek(startOfMonth(m)); !isAfter(w, end); w = addDays(w, 7)) out.push(Array.from({ length: 7 }, (_, i) => addDays(w, i)));
    return out;
}
const disabled = (d) => (props.min && isBefore(d, startOfDay(props.min))) || (props.max && isAfter(startOfDay(d), startOfDay(props.max)));
const today = new Date();
const canPrev = computed(() => !props.min || isAfter(month.value, startOfMonth(props.min)));
const canNext = computed(() => !props.max || isBefore(addMonths(month.value, props.numberOfMonths - 1), startOfMonth(props.max)));

function state(d) {
    const { from, to } = sel.value;
    if (props.mode !== 'range') return from && isSameDay(d, from) ? 'selected' : null;
    if (from && isSameDay(d, from) && (!to || isSameDay(from, to))) return 'single';
    if (from && isSameDay(d, from)) return 'start';
    if (to && isSameDay(d, to)) return 'end';
    if (from && to && isAfter(d, from) && isBefore(d, to)) return 'middle';
    return null;
}
function pick(d) {
    if (disabled(d)) return;
    if (props.mode !== 'range') {
        model.value = d;
    } else {
        const { from, to } = sel.value;
        if (!from || to) model.value = { from: d, to: undefined };
        else if (isBefore(d, from)) model.value = { from: d, to: from };
        else model.value = { from, to: d };
    }
    emit('select', model.value);
}

const monthOptions = Array.from({ length: 12 }, (_, i) => ({ value: String(i), label: format(new Date(2000, i, 1), 'MMM') }));
const yearOptions = computed(() => {
    const a = props.min ? Math.max(props.min.getFullYear(), props.startYear) : props.startYear;
    const b = props.max ? props.max.getFullYear() : props.endYear;
    return Array.from({ length: b - a + 1 }, (_, i) => ({ value: String(a + i), label: String(a + i) }));
});
const setMonth = (v) => (month.value = new Date(month.value.getFullYear(), Number(v), 1));
const setYear = (v) => (month.value = new Date(Number(v), month.value.getMonth(), 1));
</script>

<template>
    <div class="relative text-sm">
        <div class="pointer-events-none absolute inset-x-0 top-0 z-10 flex items-center justify-between">
            <button type="button" aria-label="Previous month" :disabled="!canPrev" class="pointer-events-auto grid size-8 place-items-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground disabled:opacity-40" @click="month = addMonths(month, -1)">
                <ChevronLeft class="size-4" />
            </button>
            <button type="button" aria-label="Next month" :disabled="!canNext" class="pointer-events-auto grid size-8 place-items-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground disabled:opacity-40" @click="month = addMonths(month, 1)">
                <ChevronRight class="size-4" />
            </button>
        </div>
        <div class="flex flex-col gap-4 sm:flex-row">
            <div v-for="(m, mi) in months" :key="mi" class="space-y-3">
                <div class="flex h-8 items-center justify-center text-sm font-semibold">
                    <div v-if="dropdowns && mi === 0" class="flex gap-1">
                        <Select size="sm" always-down aria-label="Month" :model-value="String(m.getMonth())" :options="monthOptions" class="pointer-events-auto relative z-20 w-auto gap-1 px-2 font-medium" @update:model-value="setMonth" />
                        <Select size="sm" always-down aria-label="Year" :model-value="String(m.getFullYear())" :options="yearOptions" class="pointer-events-auto relative z-20 w-auto gap-1 px-2 font-medium" @update:model-value="setYear" />
                    </div>
                    <template v-else>{{ format(m, 'MMMM yyyy') }}</template>
                </div>
                <table class="w-full border-collapse" role="grid">
                    <thead>
                        <tr class="flex">
                            <th v-for="w in WEEKDAYS" :key="w" class="w-9 text-center text-[11px] font-medium uppercase text-muted-foreground">{{ w }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(week, wi) in weeks(m)" :key="wi" class="mt-1 flex">
                            <td
                                v-for="d in week"
                                :key="d.toISOString()"
                                :class="
                                    cn(
                                        'relative size-9 p-0 text-center',
                                        !isSameMonth(d, m) && 'invisible',
                                        state(d) === 'start' && 'rounded-l-md bg-primary-soft',
                                        state(d) === 'end' && 'rounded-r-md bg-primary-soft',
                                        state(d) === 'middle' && 'bg-primary-soft',
                                    )
                                "
                            >
                                <button
                                    type="button"
                                    :disabled="disabled(d)"
                                    :aria-selected="!!state(d) || undefined"
                                    :class="
                                        cn(
                                            'size-9 rounded-md text-[13px] tabular-nums outline-none transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-primary',
                                            isSameDay(d, today) && 'font-bold text-primary',
                                            ['selected', 'single', 'start', 'end'].includes(state(d)) && '!bg-primary !text-primary-foreground',
                                            state(d) === 'middle' && 'hover:bg-transparent',
                                            disabled(d) && 'cursor-not-allowed text-muted-foreground/30 hover:bg-transparent',
                                        )
                                    "
                                    @click="pick(d)"
                                >
                                    {{ d.getDate() }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
