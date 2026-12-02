<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { format } from 'date-fns';
import { CalendarDays, CalendarSearch, RotateCcw } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { cn } from '@/lib/utils';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/** Laravel convention/index listing (components/site/forms/conventions-listing.tsx): Year / Month / State filters, 12 per page, "Load More". Filters live in the address. */
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const STATUS_STYLE = {
    EXPIRED: 'bg-black/55 text-white/80',
    TODAY: 'bg-accent text-accent-foreground',
    LIVE: 'bg-success text-white',
    SOON: 'bg-warning text-[oklch(0.25_0.05_85)]',
    UPCOMING: 'bg-primary text-primary-foreground',
};
const day = (ymd) => new Date(`${ymd}T00:00:00`);
const cardDates = (s, e) => `${format(day(s), 'MMM do')} – ${format(day(e), 'MMM do, yyyy')}`;
const laYear = () => Number(new Intl.DateTimeFormat('en-US', { timeZone: 'America/Los_Angeles', year: 'numeric' }).format(new Date()));

const route = useRoute();
const router = useRouter();
const q = (k) => (typeof route.query[k] === 'string' ? route.query[k] : '');
const applied = computed(() => ({ year: /^\d{4}$/.test(q('year')) ? q('year') : '', month: /^\d{1,2}$/.test(q('month')) ? q('month') : '', state: q('state') }));
const currentYear = ref(laYear());
const year = computed(() => applied.value.year || String(currentYear.value));

const options = ref(null);
const cards = ref([]);
const total = ref(0);
const page = ref(1);
const hasMore = ref(false);
const pending = ref(true);
const more = ref(false);
const error = ref(null);
let seq = 0;

async function load(p = 1) {
    const mine = ++seq;
    const params = { year: year.value, month: applied.value.month || undefined, state: applied.value.state || undefined };
    p === 1 ? (pending.value = true) : (more.value = true);
    error.value = null;
    try {
        const [res, opts] = await Promise.all([api.get('/public/conventions', { ...params, page: p }), p === 1 ? api.get('/public/conventions/filters', params) : null]);
        if (mine !== seq) return;
        cards.value = p === 1 ? res.data : [...cards.value, ...res.data];
        total.value = res.meta?.total ?? res.total ?? 0;
        hasMore.value = !!(res.meta?.hasMore ?? res.hasMore);
        page.value = p;
        if (res.years) options.value = { ...(options.value ?? {}), years: res.years };
        if (opts) options.value = { ...(options.value ?? {}), ...opts };
    } catch (e) {
        if (mine === seq) error.value = e;
    } finally {
        if (mine === seq) pending.value = more.value = false;
    }
}
watch(applied, () => load(1), { immediate: true, deep: true });

function apply(f) {
    const query = {};
    if (f.year && f.year !== String(currentYear.value)) query.year = f.year;
    if (f.month) query.month = f.month;
    if (f.state) query.state = f.state;
    router.replace({ path: route.path, query });
}
const set = (k, v) => apply({ ...applied.value, year: year.value, [k]: v });
const reset = () => apply({ year: '', month: '', state: '' });
const chips = computed(() => [
    ...(year.value !== String(currentYear.value) ? ['year'] : []),
    ...(applied.value.month ? ['month'] : []),
    ...(applied.value.state ? ['state'] : []),
]);

const years = computed(() => options.value?.years ?? [Number(year.value)]);
const monthSet = computed(() => (options.value?.months ? new Set([...options.value.months.map(Number), ...(applied.value.month ? [Number(applied.value.month)] : [])]) : null));
const states = computed(() =>
    options.value?.states ? [...new Set([...options.value.states, ...(applied.value.state ? [applied.value.state] : [])])].sort((a, b) => a.localeCompare(b)) : applied.value.state ? [applied.value.state] : [],
);
const hrefOf = (c) => `/convention/${c.code ?? c.id}/${c.slug}`;
const statusOf = (c) => String(c.status ?? '').toUpperCase();
</script>

<template>
    <div class="space-y-8">
        <section aria-labelledby="conventions-filter" class="card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b px-5 py-4">
                <h2 id="conventions-filter" class="text-base font-semibold sm:text-lg">Search Filter</h2>
                <Button variant="ghost" size="sm" :disabled="!chips.length" @click="reset"><RotateCcw /> Reset</Button>
            </div>
            <div class="p-5">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5">
                        <label for="f-year" class="text-[13px] font-medium text-foreground/90">Year</label>
                        <NativeSelect id="f-year" :model-value="year" :options="years.map((y) => ({ value: String(y), label: String(y) }))" @update:model-value="set('year', $event)" />
                    </div>
                    <div class="space-y-1.5">
                        <label for="f-month" class="text-[13px] font-medium text-foreground/90">Month</label>
                        <NativeSelect id="f-month" :model-value="applied.month" @update:model-value="set('month', $event)">
                            <option value="">All Months</option>
                            <option v-for="(m, i) in MONTHS" :key="m" :value="String(i + 1)" :disabled="monthSet ? !monthSet.has(i + 1) : false">{{ m }}</option>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1.5">
                        <label for="f-state" class="text-[13px] font-medium text-foreground/90">State</label>
                        <NativeSelect id="f-state" :model-value="applied.state" @update:model-value="set('state', $event)">
                            <option value="">All States</option>
                            <option v-for="s in states" :key="s" :value="s">{{ s }}</option>
                        </NativeSelect>
                    </div>
                </div>
            </div>
        </section>

        <section aria-labelledby="conventions-results" class="min-w-0 space-y-5">
            <h2 id="conventions-results" class="text-lg font-semibold tracking-tight" aria-live="polite">
                Showing {{ pending ? '…' : `${total} ${total === 1 ? 'Result' : 'Results'}` }}
            </h2>
            <Alert v-if="error" tone="danger" title="Couldn't load conventions">
                <p>{{ error.message }}</p>
                <Button size="sm" variant="outline" class="mt-2" @click="load(1)"><RotateCcw /> Try again</Button>
            </Alert>
            <ul v-else-if="pending" class="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                <div v-for="i in 8" :key="i" class="card overflow-hidden">
                    <Skeleton class="aspect-[4/5] h-auto rounded-none" />
                    <div class="space-y-2 p-4"><Skeleton class="h-4 w-3/4" /><Skeleton class="h-3 w-1/2" /></div>
                </div>
            </ul>
            <div v-else-if="!cards.length" class="card">
                <div class="flex flex-col items-center px-6 py-12 text-center">
                    <div class="mb-4 grid size-12 place-items-center rounded-2xl bg-muted text-muted-foreground"><CalendarSearch class="size-6" /></div>
                    <p class="text-[15px] font-semibold">No conventions found.</p>
                    <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                        Try selecting a different year or month<br />Browse a nearby state<br />Clear all filters to see all events of current year
                    </p>
                    <Button v-if="chips.length" variant="outline" class="mt-5" @click="reset"><RotateCcw /> Clear all filters</Button>
                </div>
            </div>
            <template v-else>
                <ul class="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                    <li v-for="c in cards" :key="c.code ?? c.id" class="animate-rise">
                        <article class="card card-hover group flex h-full flex-col overflow-hidden">
                            <RouterLink :to="hrefOf(c)" class="relative block aspect-[4/5] overflow-hidden bg-muted" tabindex="-1" aria-hidden="true">
                                <img v-if="c.bannerUrl" :src="c.bannerUrl" alt="" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]" />
                                <span v-else class="cover-empty block size-full" />
                                <span v-if="c.state" class="absolute top-3 left-3 max-w-[45%] truncate rounded-md bg-black/60 px-2 py-1 text-[11px] font-semibold tracking-wide text-white uppercase backdrop-blur">{{ c.state }}</span>
                                <span :class="cn('absolute top-3 right-3 rounded-md px-2 py-1 text-[11px] font-bold tracking-wide backdrop-blur', STATUS_STYLE[statusOf(c)])">● {{ statusOf(c) }}</span>
                            </RouterLink>
                            <div class="flex flex-1 flex-col gap-2 p-4">
                                <h3 class="line-clamp-3 text-[15px] leading-snug font-semibold" :title="c.name">
                                    <RouterLink :to="hrefOf(c)" class="hover:text-primary focus-visible:underline">{{ c.name }}</RouterLink>
                                </h3>
                                <p class="mt-auto flex items-center gap-2 text-[13px] text-muted-foreground"><CalendarDays class="size-4 shrink-0" />{{ cardDates(c.startDate, c.endDate) }}</p>
                            </div>
                        </article>
                    </li>
                </ul>
                <div v-if="hasMore" class="flex justify-center pt-3">
                    <Button variant="outline" size="lg" :loading="more" loading-text="Loading" @click="load(page + 1)">Load More</Button>
                </div>
            </template>
        </section>
    </div>
</template>
