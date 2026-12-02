<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { CalendarDays, ChevronDown, MapPin, Plane } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { cn } from '@/lib/utils';
import { useRequest } from '@/composables/useRequest';
import { bookHref, writeParams } from '@/lib/public/artists';
import { MONTHS } from '@/lib/public/forms';
import LegacyDarkPage from '@/components/public/LegacyDarkPage.vue';
import ListError from '@/components/public/ListError.vue';
import LoadMore from '@/components/public/LoadMore.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * /artist-travelling (tattoome-next components/site/artists/travelling-list.tsx, "Conventions / Guest Spots"):
 * artists' upcoming travel, filtered by month, year and state (Laravel's query names), 12 at a time.
 */
const route = useRoute();
const PAGE_SIZE = 12;
const q1 = (k) => (typeof route.query[k] === 'string' ? route.query[k] : '');
const f = reactive({
    month: /^(?:[1-9]|1[0-2])$/.test(q1('month')) ? q1('month') : '',
    year: /^\d{4}$/.test(q1('year')) ? q1('year') : '',
    state: q1('state').trim().slice(0, 60),
});
const options = useRequest(() => api.get('/public/travelling/options'));
const items = ref([]);
const meta = ref(null);
const pending = ref(true);
const fetching = ref(false);
const more = ref(false);
const error = ref(false);
let seq = 0;
async function load(page = 1) {
    const mine = ++seq;
    page === 1 ? (fetching.value = true) : (more.value = true);
    error.value = false;
    try {
        const res = await api.get('/public/travelling', { ...f, page, pageSize: PAGE_SIZE });
        if (mine !== seq) return;
        items.value = page === 1 ? res.data : [...items.value, ...res.data];
        meta.value = res.meta;
    } catch {
        if (mine === seq) error.value = true;
    } finally {
        if (mine === seq) pending.value = fetching.value = more.value = false;
    }
}
watch(f, () => (writeParams({ ...f }), load(1)), { immediate: true, deep: true });
const hasFilters = computed(() => !!(f.year || f.month || f.state));
const reset = () => Object.assign(f, { year: '', month: '', state: '' });
const total = computed(() => meta.value?.total ?? 0);
const selects = computed(() => [
    { key: 'month', label: 'Select Month', all: 'All Months', options: MONTHS.map((m, i) => ({ value: String(i + 1), label: m })) },
    { key: 'year', label: 'Select Year', all: 'All Years', options: [...new Set([...(options.data.value?.years ?? []).map(String), ...(f.year ? [f.year] : [])])].map((y) => ({ value: y, label: y })) },
    { key: 'state', label: 'Select State', all: 'All States', options: [...new Set([...(options.data.value?.states ?? []), ...(f.state ? [f.state] : [])])].map((s) => ({ value: s, label: s })) },
]);
const day = (d) => {
    if (!d) return '';
    const x = new Date(`${String(d).slice(0, 10)}T12:00:00`);
    return x.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
};
const description = 'See where TattooMe artists are travelling next: tattoo conventions, expos and guest spots by month, year and state. Book your spot.';
</script>

<template>
    <LegacyDarkPage path="artist-travelling" title="Conventions / Guest Spots" :description="description" body-class="bg-black">
        <div class="mx-auto max-w-[1116px]">
            <!-- Filter bar as on the old site: three labelled selects in a bordered dark box. -->
            <div class="mb-[50px] grid gap-3 border border-[#505050] bg-[#232323] p-[15px] sm:grid-cols-3 md:gap-4">
                <label v-for="s in selects" :key="s.key" class="block">
                    <span class="mb-1.5 block text-[14px] leading-[21px] text-white">{{ s.label }}</span>
                    <span class="relative block">
                        <select v-model="f[s.key]" class="h-[43px] w-full cursor-pointer appearance-none rounded-[4px] bg-[rgba(217,217,217,0.11)] pr-9 pl-4 text-[16px] text-white outline-none focus-visible:ring-2 focus-visible:ring-white/40 [&>option]:bg-[#232323]">
                            <option value="">{{ s.all }}</option>
                            <option v-for="o in s.options" :key="o.value" :value="o.value">{{ o.label }}</option>
                        </select>
                        <ChevronDown aria-hidden="true" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-white/70" />
                    </span>
                </label>
            </div>

            <ListError v-if="error && !items.length" what="travelling artists" @retry="load(1)" />
            <div v-else-if="pending" class="grid gap-6 md:grid-cols-2 xl:grid-cols-3" aria-busy="true" aria-label="Loading">
                <div v-for="i in 6" :key="i" class="space-y-3 rounded-[10px] border border-[#2e2e2e] bg-[#141414] p-5">
                    <Skeleton class="h-4 w-24" /><Skeleton class="h-6 w-3/4" /><Skeleton class="h-12 w-full" /><Skeleton class="h-10 w-full" /><Skeleton class="h-9 w-full" />
                </div>
            </div>
            <div v-else-if="!items.length" class="rounded-[10px] border border-[#2e2e2e] bg-[#141414] px-6 py-14 text-center">
                <Plane class="mx-auto size-7 text-white/50" aria-hidden="true" />
                <p class="mt-3 text-lg font-semibold">No traveling artists found</p>
                <p class="mt-1 text-sm text-[#888]">{{ hasFilters ? 'Try adjusting your filters.' : 'No artist has announced a guest spot or convention yet. Check back soon.' }}</p>
                <button v-if="hasFilters" type="button" class="mt-4 rounded-[4px] border border-white/30 px-4 py-2 text-[12px] font-bold tracking-[2px] text-white hover:bg-white/10" @click="reset">Clear filters</button>
            </div>
            <template v-else>
                <div :class="cn('grid gap-6 transition-opacity md:grid-cols-2 xl:grid-cols-3', fetching && 'opacity-60')">
                    <article v-for="t in items" :key="t.ref" class="relative flex h-full flex-col overflow-hidden rounded-[10px] border border-[#2e2e2e] bg-[#141414] text-white">
                        <div aria-hidden="true" class="absolute inset-0 bg-[url('/spa/brand/legacy/convention-card-bg.png')] bg-cover bg-center opacity-[0.12]" />
                        <div class="relative z-[1] flex flex-1 flex-col">
                            <div class="border-b border-white/[0.08] px-5 pt-3.5 pb-2 text-center">
                                <span class="flex items-center gap-2.5 text-[11px] tracking-[2px] text-white/65 italic before:h-px before:flex-1 before:bg-gradient-to-r before:from-transparent before:to-white/30 after:h-px after:flex-1 after:bg-gradient-to-l after:from-transparent after:to-white/30">I'll Be Attending</span>
                            </div>
                            <div class="px-5 pt-3.5 pb-2.5 text-center">
                                <h3 class="mb-1.5 line-clamp-3 text-[26px] leading-[30px] font-black tracking-[3px] [overflow-wrap:anywhere]" :title="t.destinationName">{{ t.destinationName }}</h3>
                                <span class="flex items-center gap-2 text-[11px] font-semibold tracking-[3px] text-white/55 before:h-px before:flex-1 before:bg-white/15 after:h-px after:flex-1 after:bg-white/15">{{ t.kind }}</span>
                            </div>
                            <div class="mt-1 border-t border-white/[0.08]">
                                <div class="flex gap-2.5 border-b border-white/[0.06] px-4 py-3">
                                    <MapPin class="mt-0.5 size-[18px] shrink-0" aria-hidden="true" />
                                    <a :href="t.mapUrl" target="_blank" rel="noreferrer" class="min-w-0 hover:underline">
                                        <span class="mb-[3px] block text-[9px] font-bold tracking-[1.5px] text-white/55">Location</span>
                                        <span class="line-clamp-2 text-[12px] font-bold">{{ [t.city, t.state].filter(Boolean).join(', ') }}</span>
                                        <span class="mt-0.5 line-clamp-4 text-[10px] leading-[13px] break-words text-[#888]">{{ t.address }}<br v-if="t.address" />{{ [t.zipCode, t.country].filter(Boolean).join(', ') }}</span>
                                    </a>
                                </div>
                                <div class="flex gap-2.5 px-4 py-3">
                                    <CalendarDays class="mt-0.5 size-[18px] shrink-0" aria-hidden="true" />
                                    <div class="min-w-0">
                                        <span class="mb-[3px] block text-[9px] font-bold tracking-[1.5px] text-white/55">Dates</span>
                                        <div class="flex flex-wrap gap-x-[5px] text-[12px] font-bold">
                                            <span>From: <span class="text-[10px] text-[#888]">{{ day(t.startDate) }}</span></span>
                                            <span>To: <span class="text-[10px] text-[#888]">{{ day(t.endDate) }}</span></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-auto border-t border-white/10 bg-[#222] px-4 py-2 text-center text-[10px] font-bold tracking-[2px] text-white/75">Walk-Ins Welcome&nbsp; •&nbsp; Book Your Spot!</div>
                            <p class="px-5 pt-2.5 pb-3.5 text-center text-[11px] font-black tracking-[1.5px] text-white/80 italic">Let's Create Something Timeless.</p>
                            <RouterLink :to="bookHref(t.artist.ref)" class="mx-4 mb-3.5 block rounded-[4px] border border-white/30 p-[9px] text-center text-[11px] font-bold tracking-[2px] text-white transition-colors hover:bg-white hover:text-black">
                                <span class="line-clamp-2">Book Now ({{ t.artist.name }})</span>
                            </RouterLink>
                        </div>
                    </article>
                </div>
                <LoadMore :shown="items.length" :total="total" :noun="['trip', 'trips']" :has-more="(meta?.page ?? 1) < (meta?.pageCount ?? 1)" :loading="more" @more="load((meta?.page ?? 1) + 1)" />
            </template>
        </div>
    </LegacyDarkPage>
</template>
