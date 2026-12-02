<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { addDays, addMonths, addWeeks, eachDayOfInterval, endOfMonth, endOfWeek, format, isSameMonth, startOfDay, startOfMonth, startOfWeek, subDays, subMonths, subWeeks } from 'date-fns';
import { CalendarDays, ChevronLeft, ChevronRight, Plus } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { isoDay } from '@/lib/format';
import { money, wall } from '@/lib/utils';
import { CAL_TONE, changes, fmtRange, isClosed, panel, shopNow } from '@/lib/appointments';
import PageHeader from '@/components/data/PageHeader.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import Segmented from '@/components/data/Segmented.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import { TONE_CLASS } from '@/components/ui/tones';
import AppointmentFormSheet from '@/components/appointments/AppointmentFormSheet.vue';
import AppointmentSheet from '@/components/appointments/AppointmentSheet.vue';
import CustomerPicker from '@/components/appointments/CustomerPicker.vue';

/** /admin/calendar and /studio/calendar: month, week, day and list views of the bookings. */
const p = panel();
const DAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
const HOUR_PX = 52;

const store = (k, v) => {
    try {
        v === undefined ? null : localStorage.setItem(k, v);
        return localStorage.getItem(k);
    } catch {
        return null;
    }
};
const view = ref(store('tm.appointments.calendar.view') || (window.innerWidth < 640 ? 'list' : 'month'));
const cursor = ref(new Date());
const selectedDay = ref(new Date());
const customer = ref(null);
const artistId = ref('');
const artists = ref([]);
if (p.multiArtist) api.get('/appointments/form-options').then((o) => (artists.value = o.artists ?? [])).catch(() => {});

const openId = ref(null);
const form = ref({ open: false, mode: 'create', sourceId: null, date: null, time: null });

watch(view, (v) => {
    store('tm.appointments.calendar.view', v);
    if (v === 'day') cursor.value = selectedDay.value;
});

const range = computed(() => {
    const c = cursor.value;
    if (view.value === 'week') return [startOfWeek(c), endOfWeek(c)];
    if (view.value === 'day') return [startOfDay(c), startOfDay(c)];
    if (view.value === 'list') return [startOfMonth(c), endOfMonth(c)];
    return [startOfWeek(startOfMonth(c)), endOfWeek(endOfMonth(c))];
});

const data = ref(null);
const loading = ref(true);
const fetching = ref(false);
const error = ref(null);
let seq = 0;
async function load() {
    const mine = ++seq;
    fetching.value = true;
    error.value = null;
    try {
        const res = await api.get('/calendar/events', { from: isoDay(range.value[0]), to: isoDay(range.value[1]), artistId: artistId.value || undefined, customerId: customer.value?.id });
        if (mine === seq) data.value = res;
    } catch (e) {
        if (mine === seq) error.value = e;
    } finally {
        if (mine === seq) {
            fetching.value = false;
            loading.value = false;
        }
    }
}
watch(() => [isoDay(range.value[0]), isoDay(range.value[1]), artistId.value, customer.value?.id], load, { immediate: true });
watch(() => changes.n, load);

const byDay = computed(() => {
    const m = new Map();
    for (const e of data.value?.events ?? []) {
        if (!e.day) continue;
        if (!m.has(e.day)) m.set(e.day, []);
        m.get(e.day).push(e);
    }
    return m;
});
const hours = computed(() => data.value?.hours ?? null);
const today = ref(shopNow().day);
const timer = setInterval(() => (today.value = shopNow().day), 60_000);
onBeforeUnmount(() => clearInterval(timer));

const bookingArtist = computed(() => (p.multiArtist ? Number(artistId.value) || null : null));
const dayHours = (d) => (hours.value ? hours.value[DAYS[d.getDay()]] : undefined);
/** Book on a day: not in the past, on an open day, and (admin / sales) with one artist chosen. */
const canCreate = (d) => (!p.multiArtist || Boolean(bookingArtist.value)) && isoDay(d) >= today.value && dayHours(d) !== null;
const create = (d, time = null) => canCreate(d) && (form.value = { open: true, mode: 'create', sourceId: null, date: isoDay(d), time });
const tone = (s) => TONE_CLASS[CAL_TONE[s] ?? 'neutral'];

function step(dir) {
    const fns = dir > 0 ? { month: addMonths, list: addMonths, week: addWeeks, day: addDays } : { month: subMonths, list: subMonths, week: subWeeks, day: subDays };
    cursor.value = fns[view.value](cursor.value, 1);
}
function goToday() {
    cursor.value = new Date();
    selectedDay.value = new Date();
}
const title = computed(() => {
    const [a, b] = range.value;
    if (view.value === 'day') return format(cursor.value, 'EEEE, MMMM d, yyyy');
    if (view.value === 'week') return `${format(a, 'MMM d')} – ${format(b, isSameMonth(a, b) ? 'd, yyyy' : 'MMM d, yyyy')}`;
    return format(cursor.value, 'MMMM yyyy');
});

const monthDays = computed(() => eachDayOfInterval({ start: range.value[0], end: range.value[1] }));
const gridDays = computed(() => (view.value === 'day' ? [cursor.value] : eachDayOfInterval({ start: range.value[0], end: range.value[1] })));
const listDays = computed(() => monthDays.value.filter((d) => byDay.value.get(isoDay(d))?.length));

/** Time grid: visible hours = working hours ∪ events, default 8–20. */
const gridHours = computed(() => {
    let min = 8;
    let max = 20;
    for (const d of gridDays.value) {
        const h = dayHours(d);
        if (h) {
            min = Math.min(min, Number(h.from.slice(0, 2)));
            max = Math.max(max, Number(h.to.slice(0, 2)) + (h.to.slice(3) !== '00' ? 1 : 0));
        }
        for (const e of byDay.value.get(isoDay(d)) ?? []) {
            const s = wall(e.startAt);
            const en = wall(e.endAt);
            if (s) min = Math.min(min, s.getHours());
            if (en && isoDay(en) === isoDay(s)) max = Math.max(max, en.getHours() + (en.getMinutes() ? 1 : 0));
        }
    }
    min = Math.max(0, min);
    max = Math.min(24, Math.max(max, min + 4));
    return Array.from({ length: max - min }, (_, i) => min + i);
});
const minuteOf = (v) => {
    const d = wall(v);
    return d ? d.getHours() * 60 + d.getMinutes() : 0;
};
/** Overlapping events side by side. */
function placed(d) {
    const list = (byDay.value.get(isoDay(d)) ?? []).filter((e) => e.startAt);
    const out = [];
    let group = [];
    let groupEnd = -1;
    const flush = () => {
        const cols = Math.max(1, ...group.map((g) => g.col + 1));
        group.forEach((g) => (g.cols = cols));
        group = [];
    };
    for (const e of list) {
        const s = minuteOf(e.startAt);
        const sameDay = e.endAt && e.endAt.slice(0, 10) === e.startAt.slice(0, 10);
        const en = sameDay ? Math.max(minuteOf(e.endAt), s + 30) : 24 * 60;
        if (s >= groupEnd) flush();
        const used = new Set(group.filter((g) => g.en > s).map((g) => g.col));
        let col = 0;
        while (used.has(col)) col++;
        const item = { e, col, cols: 1, s, en };
        group.push(item);
        out.push(item);
        groupEnd = Math.max(groupEnd, en);
    }
    flush();
    return out;
}
const top = (min) => ((min - gridHours.value[0] * 60) / 60) * HOUR_PX;
const hourLabel = (h) => format(new Date(2000, 0, 1, h), 'h a');
const slotTime = (d, h) => {
    if (!canCreate(d)) return null;
    const wh = dayHours(d);
    if (wh && (h < Number(wh.from.slice(0, 2)) || h + 1 > Number(wh.to.slice(0, 2)) + Number(wh.to.slice(3)) / 60)) return null;
    const now = shopNow();
    if (isoDay(d) === now.day && h <= now.hour) return null;
    return `${String(h).padStart(2, '0')}:00`;
};

const LEGEND = [
    ['warning', 'Deposit due'],
    ['info', 'Confirmed'],
    ['success', 'Deposit verified'],
    ['accent', 'Rescheduled'],
    ['danger', 'Deposit rejected'],
    ['neutral', 'Cancelled / no deposit'],
];
/** Phones select the day (agenda below the grid); larger screens open the booking form. */
function clickDay(d) {
    selectedDay.value = d;
    if (window.innerWidth >= 640) create(d);
}
const openForm = (mode, sourceId) => (form.value = { open: true, mode, sourceId, date: null, time: null });
</script>

<template>
    <PageHeader title="Calendar" :description="p.multiArtist ? 'Pick one artist to book into their open slots, or several to see their weeks side by side.' : p.studioAdmin ? 'Book, reschedule and cancel for the studio.' : 'Your bookings at a glance. Click a day to book.'">
        <template #actions>
            <Button size="sm" :disabled="p.multiArtist && !bookingArtist" @click="form = { open: true, mode: 'create', sourceId: null, date: today, time: null }"><Plus /> New appointment</Button>
        </template>
    </PageHeader>

    <div class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b p-3 sm:p-4 lg:flex-row lg:items-center">
            <div class="flex min-w-0 items-center gap-2">
                <div class="card flex items-center">
                    <Button variant="ghost" size="icon-sm" aria-label="Previous" @click="step(-1)"><ChevronLeft /></Button>
                    <Button variant="ghost" size="icon-sm" aria-label="Next" @click="step(1)"><ChevronRight /></Button>
                </div>
                <Button variant="outline" size="sm" @click="goToday">Today</Button>
                <h2 class="tabular ml-1 truncate text-[15px] font-semibold sm:text-base">{{ title }}</h2>
                <span v-if="fetching && !loading" class="size-1.5 animate-pulse rounded-full bg-primary" aria-label="Loading" />
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:ml-auto">
                <FilterSelect v-if="p.multiArtist" v-model="artistId" label="Artist" :options="artists.map((a) => ({ value: String(a.id), label: a.name }))" />
                <div class="w-full sm:w-60">
                    <CustomerPicker v-model="customer" compact with-appointments placeholder="Filter by customer" />
                </div>
                <Segmented v-model="view" label="Calendar view" :options="[{ value: 'month', label: 'Month' }, { value: 'week', label: 'Week' }, { value: 'day', label: 'Day' }, { value: 'list', label: 'List' }]" />
            </div>
        </div>

        <LoadError v-if="error && !data" :error="error" title="Couldn't load the calendar" @retry="load" />
        <div v-else-if="loading" class="grid grid-cols-7">
            <div v-for="i in 35" :key="i" class="h-24 border-b border-r p-2">
                <Skeleton class="h-3 w-5" />
                <Skeleton v-if="i % 3 === 0" class="mt-3 h-4 w-full" />
            </div>
        </div>

        <!-- Month -->
        <div v-else-if="view === 'month'">
            <div class="grid grid-cols-7 border-b bg-muted/40 text-center text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
                <div v-for="d in DAYS" :key="d" class="py-2"><span class="sm:hidden">{{ d.slice(0, 1) }}</span><span class="hidden sm:inline">{{ d.slice(0, 3) }}</span></div>
            </div>
            <div class="grid grid-cols-7">
                <div
                    v-for="d in monthDays"
                    :key="isoDay(d)"
                    role="button"
                    tabindex="0"
                    :aria-label="format(d, 'EEEE, MMMM d')"
                    :class="[
                        'group relative min-h-16 border-b border-r bg-card p-1.5 text-left outline-none transition-colors sm:min-h-28 sm:p-2 [&:nth-child(7n)]:border-r-0',
                        !isSameMonth(d, cursor) && 'bg-muted/30 text-muted-foreground/60',
                        dayHours(d) === null && isSameMonth(d, cursor) && 'bg-[repeating-linear-gradient(135deg,transparent,transparent_6px,var(--muted)_6px,var(--muted)_7px)]',
                        canCreate(d) ? 'cursor-pointer hover:bg-primary-soft/30 focus-visible:bg-primary-soft/40' : 'cursor-default',
                        isoDay(d) === isoDay(selectedDay) && 'max-sm:ring-2 max-sm:ring-inset max-sm:ring-primary',
                    ]"
                    @click="clickDay(d)"
                    @keydown.enter="create(d)"
                >
                    <span :class="['tabular grid size-6 place-items-center rounded-full text-xs font-medium', isoDay(d) === today && 'bg-primary font-semibold text-primary-foreground']">{{ format(d, 'd') }}</span>
                    <span v-if="canCreate(d)" class="pointer-events-none absolute right-1.5 top-1.5 hidden size-6 place-items-center rounded-full bg-primary text-primary-foreground opacity-0 shadow-md transition-opacity group-hover:opacity-100 sm:grid" aria-hidden="true"><Plus class="size-3.5" /></span>
                    <div v-if="byDay.get(isoDay(d))?.length" class="mt-1 flex flex-wrap gap-0.5 sm:hidden">
                        <span v-for="e in byDay.get(isoDay(d)).slice(0, 4)" :key="e.id" :class="['size-1.5 rounded-full bg-current ring-0', tone(e.status)]" />
                    </div>
                    <div class="relative z-10 mt-1 hidden space-y-0.5 sm:block">
                        <button
                            v-for="e in (byDay.get(isoDay(d)) ?? []).slice(0, 3)"
                            :key="e.id"
                            type="button"
                            :title="[e.customer?.name, e.designName, p.multiArtist && e.artist ? `with ${e.artist.name}` : null].filter(Boolean).join(' · ')"
                            :class="['flex w-full min-w-0 items-center gap-1 truncate rounded-md px-1.5 py-0.5 text-left text-[11px] font-medium ring-1 ring-inset transition-transform hover:-translate-y-px', tone(e.status), isClosed(e.status) && 'line-through opacity-60']"
                            @click.stop="openId = e.id"
                        >
                            <span class="tabular shrink-0 opacity-80">{{ format(wall(e.startAt), 'h:mma').toLowerCase().replace(':00', '') }}</span>
                            <span class="truncate">{{ e.customer?.name }}</span>
                        </button>
                        <button v-if="(byDay.get(isoDay(d))?.length ?? 0) > 3" type="button" class="w-full rounded px-1.5 text-left text-[11px] font-semibold text-muted-foreground hover:bg-muted hover:text-foreground" @click.stop="cursor = d; selectedDay = d; view = 'day'">
                            +{{ byDay.get(isoDay(d)).length - 3 }} more
                        </button>
                    </div>
                </div>
            </div>
            <!-- Phones: the selected day's bookings -->
            <div class="border-t p-3 sm:hidden">
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-sm font-semibold">{{ format(selectedDay, 'EEEE, MMM d') }}</p>
                    <Button v-if="canCreate(selectedDay)" size="xs" variant="soft" @click="create(selectedDay)"><Plus /> Book</Button>
                </div>
                <ul v-if="byDay.get(isoDay(selectedDay))?.length" class="space-y-1.5">
                    <li v-for="(e, i) in byDay.get(isoDay(selectedDay))" :key="e.id" class="stagger" :style="{ '--i': i }">
                        <button type="button" class="card flex w-full items-center gap-3 p-2.5 text-left hover:bg-muted/50" @click="openId = e.id">
                            <span :class="['h-9 w-1 shrink-0 rounded-full bg-current', tone(e.status)]" />
                            <span class="min-w-0 flex-1">
                                <span :class="['block truncate text-sm font-medium', isClosed(e.status) && 'line-through opacity-60']">{{ e.customer?.name }}</span>
                                <span class="block truncate text-xs text-muted-foreground">{{ fmtRange(e) }} · {{ e.designName || '—' }}</span>
                            </span>
                        </button>
                    </li>
                </ul>
                <p v-else class="py-4 text-center text-[13px] text-muted-foreground">Nothing booked.</p>
            </div>
        </div>

        <!-- Week / day -->
        <div v-else-if="view === 'week' || view === 'day'" class="scrollbar-pretty overflow-x-auto">
            <div :class="view === 'week' && 'min-w-[44rem]'">
                <div class="grid border-b bg-muted/40" :style="{ gridTemplateColumns: `3.5rem repeat(${gridDays.length}, minmax(0, 1fr))` }">
                    <div />
                    <div v-for="d in gridDays" :key="isoDay(d)" class="border-l px-2 py-2 text-center">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">{{ format(d, 'EEE') }}</p>
                        <p :class="['tabular mx-auto mt-0.5 grid size-7 place-items-center rounded-full text-sm font-semibold', isoDay(d) === today && 'bg-primary text-primary-foreground']">{{ format(d, 'd') }}</p>
                    </div>
                </div>
                <div class="relative grid" :style="{ gridTemplateColumns: `3.5rem repeat(${gridDays.length}, minmax(0, 1fr))` }">
                    <div>
                        <div v-for="h in gridHours" :key="h" class="relative text-right" :style="{ height: `${HOUR_PX}px` }">
                            <span v-if="h !== gridHours[0]" class="tabular absolute -top-2 right-2 text-[10px] text-muted-foreground">{{ hourLabel(h) }}</span>
                        </div>
                    </div>
                    <div v-for="d in gridDays" :key="isoDay(d)" :class="['relative border-l', dayHours(d) === null && 'bg-[repeating-linear-gradient(135deg,transparent,transparent_6px,var(--muted)_6px,var(--muted)_7px)]']">
                        <button
                            v-for="h in gridHours"
                            :key="h"
                            type="button"
                            :disabled="!slotTime(d, h)"
                            :aria-label="slotTime(d, h) ? `New appointment ${format(d, 'MMM d')} at ${hourLabel(h)}` : `${hourLabel(h)}: not bookable`"
                            class="group relative block w-full border-b border-dashed border-border/70 transition-colors hover:bg-primary-soft/40 disabled:cursor-default disabled:hover:bg-transparent"
                            :style="{ height: `${HOUR_PX}px` }"
                            @click="create(d, slotTime(d, h))"
                        >
                            <span v-if="slotTime(d, h)" class="pointer-events-none absolute inset-0 hidden place-items-center opacity-0 transition-opacity group-hover:opacity-100 sm:grid"><span class="grid size-6 place-items-center rounded-full bg-primary text-primary-foreground shadow-md"><Plus class="size-3.5" /></span></span>
                        </button>
                        <button
                            v-for="({ e, col, cols, s, en }, i) in placed(d)"
                            :key="e.id"
                            type="button"
                            :style="{ top: `${top(s) + 1}px`, height: `${Math.max(22, top(en) - top(s) - 2)}px`, left: `calc(${(col / cols) * 100}% + 2px)`, width: `calc(${100 / cols}% - 4px)`, '--i': i }"
                            :class="['stagger absolute z-10 overflow-hidden rounded-md px-1.5 py-1 text-left text-[11px] leading-tight shadow-sm ring-1 ring-inset transition-transform hover:z-20 hover:-translate-y-px', tone(e.status), isClosed(e.status) && 'opacity-55']"
                            @click="openId = e.id"
                        >
                            <p :class="['truncate font-semibold', isClosed(e.status) && 'line-through']">{{ e.customer?.name }}</p>
                            <p class="truncate opacity-80">{{ fmtRange(e) }}</p>
                            <p v-if="top(en) - top(s) > 50" class="truncate opacity-80">{{ e.designName }}<template v-if="p.multiArtist && e.artist"> · {{ e.artist.name }}</template></p>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- List -->
        <div v-else>
            <EmptyState v-if="!listDays.length" :icon="CalendarDays" title="Nothing booked this month" body="Use the arrows to look at other months, or book a new appointment." />
            <div v-else class="divide-y">
                <section v-for="d in listDays" :key="isoDay(d)" class="grid gap-3 p-3 sm:grid-cols-[9rem_1fr] sm:p-4">
                    <div class="flex items-baseline gap-2 sm:block">
                        <p :class="['text-sm font-semibold', isoDay(d) === today && 'text-primary']">{{ format(d, 'EEE, MMM d') }}</p>
                        <p class="tabular text-xs text-muted-foreground">
                            {{ byDay.get(isoDay(d)).length }} booking{{ byDay.get(isoDay(d)).length === 1 ? '' : 's' }} ·
                            {{ money(byDay.get(isoDay(d)).filter((e) => !isClosed(e.status)).reduce((s, e) => s + (e.totalQuote ?? 0), 0)) }}
                        </p>
                    </div>
                    <ul class="space-y-1.5">
                        <li v-for="(e, i) in byDay.get(isoDay(d))" :key="e.id" class="stagger" :style="{ '--i': i }">
                            <button type="button" class="card flex w-full items-center gap-3 p-2.5 text-left transition-colors hover:bg-muted/50" @click="openId = e.id">
                                <span :class="['h-9 w-1 shrink-0 rounded-full bg-current', tone(e.status)]" />
                                <span class="min-w-0 flex-1">
                                    <span :class="['block truncate text-sm font-medium', isClosed(e.status) && 'line-through opacity-60']">{{ e.customer?.name }}</span>
                                    <span class="block truncate text-xs text-muted-foreground">{{ fmtRange(e) }} · {{ e.designName || '—' }}<template v-if="p.multiArtist && e.artist"> · {{ e.artist.name }}</template></span>
                                </span>
                                <StatusBadge :status="e.status || 'UNKNOWN'" class="hidden min-[420px]:inline-flex" />
                            </button>
                        </li>
                    </ul>
                </section>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t px-4 py-2.5 text-[11px] text-muted-foreground">
            <span v-for="[t, l] in LEGEND" :key="l" class="inline-flex items-center gap-1.5"><span :class="['size-2 rounded-full bg-current', TONE_CLASS[t]]" />{{ l }}</span>
            <span v-if="p.multiArtist && !bookingArtist" class="sm:ml-auto">Choose an artist to book from the calendar.</span>
            <span v-else-if="data && !hours && (p.isArtist || bookingArtist)" class="sm:ml-auto">No business hours set · add them in the artist profile time table.</span>
        </div>
    </div>

    <AppointmentSheet v-model:id="openId" @copy="(a) => ((openId = null), openForm('copy', a.id))" @edit="(a) => ((openId = null), openForm('edit', a.id))" />
    <AppointmentFormSheet v-model:open="form.open" :mode="form.mode" :source-id="form.sourceId" :initial-date="form.date" :initial-time="form.time" :artist-id="bookingArtist" @saved="(id) => id && (openId = id)" />
</template>
