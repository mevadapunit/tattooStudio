<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { addMonths, eachDayOfInterval, endOfMonth, endOfWeek, format, isSameDay, isSameMonth, isToday, startOfMonth, startOfWeek, subMonths } from 'date-fns';
import { ArrowRight, CalendarPlus, ChevronLeft, ChevronRight, Clock, Plus } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { isoDay } from '@/lib/format';
import { useLiveReload } from '@/lib/live';
import { cn } from '@/lib/utils';
import { statusTone, TONE_CLASS } from '../ui/tones';
import Button from '../ui/Button.vue';
import EmptyState from '../ui/EmptyState.vue';
import Skeleton from '../ui/Skeleton.vue';
import Spinner from '../ui/Spinner.vue';
import StatusBadge from '../ui/StatusBadge.vue';

/** Month grid + day agenda for the dashboard (tattoome-next dashboard/dashboard-calendar). Data: GET /dashboard/calendar. */
const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const DAY_KEYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
const DOT = { neutral: 'bg-muted-foreground', info: 'bg-primary', success: 'bg-success', warning: 'bg-warning', danger: 'bg-danger', accent: 'bg-accent' };
const dot = (status) => (status ? DOT[statusTone(status)] : DOT.info);

const month = ref(startOfMonth(new Date()));
const selected = ref(new Date());
const data = ref(null);
const fetching = ref(false);
const pending = computed(() => data.value === null);

const range = computed(() => {
    const from = startOfWeek(startOfMonth(month.value));
    const to = endOfWeek(endOfMonth(month.value));
    return { from, to, days: eachDayOfInterval({ start: from, end: to }) };
});

let seq = 0;
async function load() {
    const n = ++seq;
    fetching.value = true;
    try {
        const res = await api.get('/dashboard/calendar', { from: isoDay(range.value.from), to: isoDay(range.value.to) });
        if (n === seq) data.value = res;
    } catch {
        if (n === seq && !data.value) data.value = { appointments: [], hours: null };
    } finally {
        if (n === seq) fetching.value = false;
    }
}
watch(() => isoDay(range.value.from), load, { immediate: true });
useLiveReload(load);

/** Shop wall time "YYYY-MM-DDTHH:mm" → local Date with the same wall clock. */
const wallDate = (s) => (s ? new Date(s.length === 16 ? `${s}:00` : s) : null);
const at = (a) => wallDate(a.localStart) ?? wallDate(a.startAt);
const atEnd = (a) => wallDate(a.localEnd) ?? wallDate(a.endAt);

const byDay = computed(() => {
    const m = new Map();
    for (const a of data.value?.appointments ?? []) {
        const k = isoDay(at(a));
        m.set(k, [...(m.get(k) ?? []), a]);
    }
    return m;
});

const role = computed(() => auth.user?.role);
const base = computed(() => (role.value === 'ADMIN' ? '/admin' : role.value === 'CUSTOMER' ? '/account' : '/studio'));
const canCreate = computed(() => role.value === 'ARTIST');
const fullCalendar = computed(() => (role.value === 'ADMIN' ? '/admin/calendar' : role.value === 'ARTIST' ? '/studio/calendar' : null));
const showArtist = computed(() => ['ADMIN', 'SALES', 'CUSTOMER'].includes(role.value));

/** Start times still bookable that day (hourly from opening, a 1-hour session ends by closing, nothing in the past). */
function openSlots(hours, d) {
    const now = new Date();
    if (isoDay(d) < isoDay(now)) return [];
    const wh = hours ? hours[DAY_KEYS[d.getDay()]] : { from: '09:00', to: '17:00' };
    if (!wh) return [];
    const toMin = (t) => Number(t.slice(0, 2)) * 60 + Number(t.slice(3, 5));
    const nowMin = isoDay(d) === isoDay(now) ? now.getHours() * 60 + now.getMinutes() : -1;
    const out = [];
    for (let m = toMin(wh.from); m + 60 <= toMin(wh.to); m += 60) if (m >= nowMin) out.push(m);
    return out;
}
const bookable = (d) => canCreate.value && !!data.value && openSlots(data.value.hours, d).length > 0;
const selectedOpen = computed(() => bookable(selected.value));
const dayItems = computed(() => byDay.value.get(isoDay(selected.value)) ?? []);
const monthTotal = computed(() => (data.value?.appointments ?? []).filter((a) => isSameMonth(at(a), month.value)).length);
const closedSelected = computed(() => canCreate.value && data.value?.hours && !data.value.hours[DAY_KEYS[selected.value.getDay()]]);

function go(d) {
    month.value = startOfMonth(d);
    selected.value = d;
}
function pick(day) {
    selected.value = day;
    if (!isSameMonth(day, month.value)) month.value = startOfMonth(day);
}
const apptHref = (a) => (role.value === 'CUSTOMER' ? `/account/appointments/${encodeURIComponent(a.identifier)}` : `${base.value}/appointments/${a.id}`);
const subtitle = (a) => [role.value !== 'CUSTOMER' && a.customerName ? a.title : null, showArtist.value ? a.artistName : null].filter(Boolean).join(' · ') || a.identifier;
</script>

<template>
    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-3.5">
            <div class="flex items-center gap-3">
                <h2 class="text-[15px] font-semibold">Calendar</h2>
                <span class="text-[13px] text-muted-foreground">{{ pending ? '…' : `${monthTotal} appointment${monthTotal === 1 ? '' : 's'} in ${format(month, 'MMMM')}` }}</span>
                <Spinner v-if="fetching && !pending" class="size-3.5 text-muted-foreground" />
            </div>
            <div class="flex items-center gap-1">
                <Button variant="outline" size="sm" @click="go(new Date())">Today</Button>
                <Button variant="ghost" size="icon-sm" aria-label="Previous month" @click="month = subMonths(month, 1)"><ChevronLeft /></Button>
                <span class="tabular min-w-28 text-center text-sm font-medium">{{ format(month, 'MMMM yyyy') }}</span>
                <Button variant="ghost" size="icon-sm" aria-label="Next month" @click="month = addMonths(month, 1)"><ChevronRight /></Button>
                <Button v-if="fullCalendar" variant="ghost" size="sm" class="hidden sm:inline-flex" :to="fullCalendar">Open <ArrowRight /></Button>
            </div>
        </div>

        <div class="grid lg:grid-cols-[1.6fr_1fr]">
            <div class="border-b p-3 sm:p-4 lg:border-b-0 lg:border-r">
                <div class="grid grid-cols-7 pb-1.5">
                    <div v-for="d in WEEKDAYS" :key="d" class="text-center text-[11px] font-medium uppercase tracking-wide text-muted-foreground">{{ d }}</div>
                </div>
                <div :key="month.toISOString()" class="grid animate-fade-in grid-cols-7 overflow-hidden rounded-lg border">
                    <div
                        v-for="day in range.days"
                        :key="day.toISOString()"
                        class="group relative border-b border-r [&:nth-child(7n)]:border-r-0 [&:nth-last-child(-n+7)]:border-b-0"
                    >
                        <button
                            type="button"
                            :aria-pressed="isSameDay(day, selected)"
                            :aria-label="`${format(day, 'EEEE, MMMM d')}: ${(byDay.get(isoDay(day)) ?? []).length} appointments`"
                            :class="
                                cn(
                                    'relative flex size-full min-h-12 flex-col items-stretch gap-1 bg-card p-1 text-left outline-none transition-colors hover:bg-muted/50 focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-primary sm:min-h-[88px] sm:p-1.5',
                                    !isSameMonth(day, month) && 'bg-muted/30 text-muted-foreground/60',
                                    isSameDay(day, selected) && 'bg-primary-soft/50 hover:bg-primary-soft/60',
                                )
                            "
                            @click="pick(day)"
                        >
                            <span
                                :class="
                                    cn(
                                        'tabular grid size-6 place-items-center self-center rounded-full text-xs font-medium sm:self-start',
                                        isToday(day) && 'bg-primary text-primary-foreground',
                                        isSameDay(day, selected) && !isToday(day) && 'text-primary ring-1 ring-primary',
                                    )
                                "
                            >
                                {{ format(day, 'd') }}
                            </span>
                            <template v-if="!pending">
                                <span v-if="(byDay.get(isoDay(day)) ?? []).length" class="flex justify-center gap-0.5 sm:hidden">
                                    <span v-for="a in (byDay.get(isoDay(day)) ?? []).slice(0, 3)" :key="a.id" :class="cn('size-1.5 rounded-full', dot(a.status))" />
                                </span>
                                <span class="hidden flex-col gap-0.5 sm:flex">
                                    <span
                                        v-for="a in (byDay.get(isoDay(day)) ?? []).slice(0, 2)"
                                        :key="a.id"
                                        :class="cn('truncate rounded px-1 py-px text-[11px] font-medium', TONE_CLASS[a.status ? statusTone(a.status) : 'info'])"
                                    >
                                        <span class="tabular opacity-80">{{ format(at(a), 'h:mma').toLowerCase() }}</span> {{ a.customerName ?? a.title }}
                                    </span>
                                    <span v-if="(byDay.get(isoDay(day)) ?? []).length > 2" class="px-1 text-[11px] font-medium text-muted-foreground">+{{ (byDay.get(isoDay(day)) ?? []).length - 2 }} more</span>
                                </span>
                            </template>
                        </button>
                        <RouterLink
                            v-if="bookable(day)"
                            :to="`/studio/appointments?new=1&date=${isoDay(day)}`"
                            :aria-label="`New appointment on ${format(day, 'MMMM d')}`"
                            title="New appointment"
                            :class="
                                cn(
                                    'absolute z-10 hidden place-items-center rounded-full bg-primary text-primary-foreground opacity-0 shadow-md ring-4 ring-primary/15 transition-opacity focus-visible:opacity-100 group-hover:opacity-100 sm:grid',
                                    (byDay.get(isoDay(day)) ?? []).length ? 'right-1 top-1 size-6' : 'left-1/2 top-1/2 size-8 -translate-x-1/2 -translate-y-1/2',
                                )
                            "
                        >
                            <Plus :class="(byDay.get(isoDay(day)) ?? []).length ? 'size-3.5' : 'size-4'" />
                        </RouterLink>
                    </div>
                </div>
            </div>

            <div class="flex min-h-64 flex-col">
                <div class="flex items-center justify-between gap-2 px-5 pb-2 pt-4">
                    <div>
                        <p class="text-sm font-semibold">{{ isToday(selected) ? 'Today' : format(selected, 'EEEE') }}</p>
                        <p class="text-xs text-muted-foreground">{{ format(selected, 'MMMM d, yyyy') }}</p>
                    </div>
                    <Button v-if="selectedOpen" variant="soft" size="sm" :to="`/studio/appointments?new=1&date=${isoDay(selected)}`"><CalendarPlus /> New</Button>
                </div>
                <div v-if="pending" class="space-y-2 px-5 py-2">
                    <Skeleton v-for="i in 3" :key="i" class="h-14 w-full" />
                </div>
                <ul v-else-if="dayItems.length" :key="isoDay(selected)" class="flex-1 space-y-1.5 overflow-y-auto px-3 pb-4 lg:max-h-[420px]">
                    <li v-for="(a, i) in dayItems" :key="a.id" class="stagger" :style="{ '--i': i }">
                        <RouterLink :to="apptHref(a)" class="card group flex gap-3 p-3 transition-all hover:border-input hover:shadow-[var(--shadow-card)]">
                            <span :class="cn('w-1 shrink-0 rounded-full', dot(a.status))" />
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                                    <Clock class="size-3" />
                                    <span class="tabular">{{ format(at(a), 'h:mm a') }}<template v-if="a.endAt"> – {{ format(atEnd(a), 'h:mm a') }}</template></span>
                                </span>
                                <span class="mt-0.5 block truncate text-sm font-medium">{{ role !== 'CUSTOMER' && a.customerName ? a.customerName : a.title }}</span>
                                <span class="block truncate text-xs text-muted-foreground">{{ subtitle(a) }}</span>
                            </span>
                            <StatusBadge v-if="a.status" :status="a.status" class="self-start" />
                        </RouterLink>
                    </li>
                </ul>
                <EmptyState
                    v-else
                    class="flex-1 !py-10"
                    :icon="CalendarPlus"
                    title="No appointments"
                    :body="selectedOpen ? 'Nothing booked this day. Add one to block the time.' : closedSelected ? 'Closed this day (outside business hours).' : 'Nothing booked this day.'"
                />
            </div>
        </div>
    </div>
</template>
