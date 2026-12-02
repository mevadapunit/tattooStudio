<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { addDays, format } from 'date-fns';
import { CalendarOff, ChevronLeft, ChevronRight, Clock } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { shopToday } from '@/lib/customer/constants';
import Alert from '@/components/ui/Alert.vue';
import DatePicker from '@/components/ui/DatePicker.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * Day strip (next 60 days + any later date) and the artist's free start times for the picked day,
 * from GET `path`?date=. v-model: { date: 'yyyy-MM-dd', time: 'HH:mm' | null }. Emits `slots` with
 * the day's response (travel notice, labels) so the page can show a summary.
 */
const model = defineModel({ type: Object, required: true });
const props = defineProps({ path: { type: String, required: true } });
const emit = defineEmits(['slots']);

const today = shopToday();
const fromIso = (s) => {
    const [y, m, d] = s.split('-').map(Number);
    return new Date(y, m - 1, d);
};
const iso = (d) => format(d, 'yyyy-MM-dd');
const span = computed(() => Math.max(60, Math.round((fromIso(model.value.date) - fromIso(today)) / 86400000) + 8));
const days = computed(() => Array.from({ length: span.value }, (_, i) => iso(addDays(fromIso(today), i))));

const data = ref(null);
const loading = ref(false);
const error = ref(null);
let seq = 0;
async function load() {
    const mine = ++seq;
    loading.value = true;
    error.value = null;
    try {
        const res = await api.get(props.path, { date: model.value.date });
        if (mine !== seq) return;
        data.value = res;
        emit('slots', res);
        if (model.value.time && !res.slots.some((s) => s.time === model.value.time)) model.value = { ...model.value, time: null };
    } catch (e) {
        if (mine === seq) error.value = e;
    } finally {
        if (mine === seq) loading.value = false;
    }
}
watch(() => model.value.date, load, { immediate: true });
defineExpose({ reload: load });

const pickDay = (d) => d && d >= today && (model.value = { date: d, time: null });
const strip = ref(null);
watch(
    () => model.value.date,
    async (d) => {
        await nextTick();
        strip.value?.querySelector(`[data-day="${d}"]`)?.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
    },
);
const page = (dir) => strip.value?.scrollBy({ left: dir * strip.value.clientWidth * 0.8, behavior: 'smooth' });
const fmtDayShort = (s) => (s ? format(fromIso(s), 'MMM d') : '');
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <p class="text-sm font-medium">{{ format(fromIso(model.date), 'EEEE, MMMM d') }}</p>
            <div class="w-44">
                <DatePicker :model-value="model.date" :min="today" placeholder="Other date" @update:model-value="(d) => d && pickDay(d)" />
            </div>
        </div>

        <div class="relative">
            <div ref="strip" role="listbox" aria-label="Pick a day" class="scrollbar-pretty -mx-1 flex snap-x gap-1.5 overflow-x-auto px-1 pb-1 sm:mx-8">
                <button
                    v-for="d in days"
                    :key="d"
                    type="button"
                    role="option"
                    :aria-selected="d === model.date"
                    :data-day="d"
                    :class="[
                        'flex w-14 shrink-0 select-none snap-start flex-col items-center rounded-xl border py-2 transition-all active:scale-95',
                        d === model.date ? 'border-primary bg-primary text-primary-foreground shadow-sm' : 'bg-card hover:border-foreground/25',
                    ]"
                    @click="pickDay(d)"
                >
                    <span :class="['text-[10px] font-semibold uppercase', d === model.date ? 'text-primary-foreground/80' : 'text-muted-foreground']">{{ d === today ? 'Today' : format(fromIso(d), 'EEE') }}</span>
                    <span class="tabular text-lg font-bold leading-tight">{{ format(fromIso(d), 'd') }}</span>
                    <span :class="['text-[10px]', d === model.date ? 'text-primary-foreground/80' : 'text-muted-foreground']">{{ format(fromIso(d), 'MMM') }}</span>
                </button>
            </div>
            <button type="button" aria-label="Earlier days" class="absolute left-0 top-1/2 hidden size-7 -translate-y-1/2 place-items-center rounded-full border bg-card text-muted-foreground shadow-sm hover:text-foreground sm:grid" @click="page(-1)">
                <ChevronLeft class="size-4" />
            </button>
            <button type="button" aria-label="Later days" class="absolute right-0 top-1/2 hidden size-7 -translate-y-1/2 place-items-center rounded-full border bg-card text-muted-foreground shadow-sm hover:text-foreground sm:grid" @click="page(1)">
                <ChevronRight class="size-4" />
            </button>
        </div>

        <Alert v-if="data?.travel" tone="warning" title="The artist is travelling this day">
            Bookings on {{ fmtDayShort(data.travel.startDate) }} – {{ fmtDayShort(data.travel.endDate) }} take place at <strong>{{ data.travel.destinationName }}</strong>{{ data.travel.city ? `, ${data.travel.city}` : '' }}{{ data.travel.state ? `, ${data.travel.state}` : '' }}.
        </Alert>

        <LoadError v-if="error" :error="error" title="Couldn't load the available times" @retry="load" />
        <div v-else-if="!data || (loading && data.date !== model.date)" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
            <Skeleton v-for="i in 8" :key="i" class="h-11 rounded-lg" />
        </div>
        <div v-else-if="data.closed" class="flex flex-col items-center rounded-xl border border-dashed px-6 py-8 text-center">
            <CalendarOff class="mb-2 size-6 text-muted-foreground" />
            <p class="text-sm font-semibold">The artist is closed this day</p>
            <p class="mt-0.5 text-[13px] text-muted-foreground">Pick another date.</p>
        </div>
        <div v-else-if="!data.slots.length" class="flex flex-col items-center rounded-xl border border-dashed px-6 py-8 text-center">
            <CalendarOff class="mb-2 size-6 text-muted-foreground" />
            <p class="text-sm font-semibold">No available slots</p>
            <p class="mt-0.5 text-[13px] text-muted-foreground">No available slots for this date and duration. Try another date.</p>
        </div>
        <div v-else>
            <div :class="['grid grid-cols-3 gap-2 transition-opacity sm:grid-cols-4', loading && 'opacity-60']" role="radiogroup" aria-label="Available times">
                <button
                    v-for="(s, i) in data.slots"
                    :key="s.time"
                    type="button"
                    role="radio"
                    :aria-checked="model.time === s.time"
                    :style="{ '--i': i }"
                    :class="[
                        'stagger relative h-11 rounded-lg border text-sm font-medium tabular-nums transition-all active:scale-95 disabled:cursor-not-allowed disabled:opacity-60',
                        model.time === s.time ? 'border-primary bg-primary-soft text-primary ring-2 ring-primary/20' : 'bg-card hover:border-primary/50',
                    ]"
                    @click="model = { ...model, time: s.time }"
                >
                    {{ s.label }}
                    <span v-if="s.current" class="absolute -top-2 left-1/2 -translate-x-1/2 rounded-full bg-accent px-1.5 text-[9px] font-bold uppercase text-white">Current</span>
                </button>
            </div>
            <p class="mt-3 flex items-center gap-1.5 text-xs text-muted-foreground">
                <Clock class="size-3.5" /> {{ data.hours }} h session · Studio time (Pacific)
            </p>
        </div>
    </div>
</template>
