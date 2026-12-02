<script setup>
import { computed, ref, watch } from 'vue';
import { CalendarX2, Clock } from 'lucide-vue-next';
import { api } from '@/lib/api';
import Skeleton from '@/components/ui/Skeleton.vue';

/** Start-time grid for a day: the artist's timetable, booked and past times disabled. v-model = "HH:mm". */
const model = defineModel({ type: String, default: '' });
const props = defineProps({
    date: { type: String, default: '' },
    duration: { type: Number, default: 1 },
    artistId: { type: Number, default: null },
    excludeId: { type: Number, default: null },
    needArtist: Boolean,
    invalid: Boolean,
});

const data = ref(null);
const loading = ref(false);
const error = ref(null);
const enabled = computed(() => Boolean(props.date) && props.duration >= 0.5 && !props.needArtist);
let seq = 0;

async function load() {
    if (!enabled.value) return;
    const mine = ++seq;
    loading.value = true;
    error.value = null;
    try {
        const res = await api.get('/appointments/slots', { date: props.date, duration: props.duration, artistId: props.artistId ?? undefined, excludeId: props.excludeId ?? undefined });
        if (mine !== seq) return;
        data.value = res;
        // Drop a selection that is no longer offered.
        if (model.value && !res.slots.some((s) => s.time === model.value && s.available)) model.value = '';
    } catch (e) {
        if (mine === seq) error.value = e;
    } finally {
        if (mine === seq) loading.value = false;
    }
}
watch(() => [props.date, props.duration, props.artistId, props.excludeId, props.needArtist], load, { immediate: true });

const open = computed(() => data.value?.slots.filter((s) => s.available).length ?? 0);
const clock = (t) => {
    if (!t) return '';
    const [h, m] = t.split(':').map(Number);
    return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`;
};
</script>

<template>
    <p v-if="needArtist" class="rounded-lg border border-dashed px-3 py-4 text-center text-[13px] text-muted-foreground">Choose an artist to see open times.</p>
    <p v-else-if="!enabled" class="rounded-lg border border-dashed px-3 py-4 text-center text-[13px] text-muted-foreground">Pick a date and duration to see open times.</p>
    <div v-else-if="loading && !data" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
        <Skeleton v-for="i in 8" :key="i" class="h-10 rounded-lg" />
    </div>
    <p v-else-if="error" class="text-[13px] text-danger">{{ error.message || "Couldn't load times. Try another date." }}</p>
    <div v-else-if="data?.closed" class="flex items-center gap-2.5 rounded-lg border border-dashed px-3 py-4 text-[13px] text-muted-foreground">
        <CalendarX2 class="size-4 shrink-0" />
        {{ data.noTimetable ? 'No business hours are set for this artist (Artist Profile → time table).' : 'Closed on this day. Pick another date.' }}
    </div>
    <div v-else-if="data" :class="['space-y-2 transition-opacity', loading && 'opacity-60']">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
            <span class="inline-flex items-center gap-1"><Clock class="size-3.5" /> Hours {{ clock(data.hours?.from) }} – {{ clock(data.hours?.to) }}</span>
            <span class="tabular">{{ open }} open</span>
        </div>
        <p v-if="!data.slots.length" class="rounded-lg border border-dashed px-3 py-4 text-center text-[13px] text-muted-foreground">No time left on this day for a {{ duration }}-hour session.</p>
        <div v-else role="radiogroup" :aria-invalid="invalid || undefined" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
            <button
                v-for="(s, i) in data.slots"
                :key="s.time"
                type="button"
                role="radio"
                :aria-checked="model === s.time"
                :disabled="!s.available"
                :title="s.available ? undefined : s.reason === 'past' ? 'Already passed' : 'Already booked'"
                :style="{ '--i': i }"
                :class="[
                    'stagger tabular h-10 rounded-lg border text-[13px] font-medium transition-all',
                    model === s.time ? 'border-primary bg-primary text-primary-foreground shadow-sm' : 'bg-card hover:border-primary/50 hover:bg-primary-soft/40',
                    !s.available && 'cursor-not-allowed border-dashed bg-muted/40 text-muted-foreground/60 line-through hover:border-border hover:bg-muted/40',
                    invalid && model !== s.time && s.available && 'border-danger/50',
                ]"
                @click="model = s.time"
            >
                {{ s.label }}
            </button>
        </div>
    </div>
</template>
