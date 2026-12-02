<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { BadgeCheck, Brush, Images, LocateFixed, MapPin, SearchX, Store } from 'lucide-vue-next';
import { cn, money } from '@/lib/utils';
import { useList } from '@/composables/useList';
import { useLookups } from '@/lib/customer/options';
import { artistHref, quoteNewHref, STATE_OPTIONS } from '@/lib/customer/constants';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Pagination from '@/components/data/Pagination.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Input from '@/components/ui/Input.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/**
 * Find an artist inside the customer panel: "Tattoo artist" mode (name, city, state, style, ZIP + miles)
 * or "Tattoo image" mode (style, subject, placement, ZIP + miles).
 */
const MILES = ['25', '50', '75', '100'];
const DEFAULT_MILES = { artist: '50', image: '100' };
// The path and params depend on the mode filter; before useList returns, read it from the URL.
const route = useRoute();
let self = null;
const modeNow = () => (self ? self.state.filters.mode : route.query.mode) === 'image';
const list = useList(() => (modeNow() ? '/customer/artists/images' : '/customer/artists'), {
    sort: 'name',
    pageSize: 12,
    filters: { mode: 'artist', city: '', state: '', style: '', subject: '', placement: '', zip: '', miles: '' },
    params: () => (modeNow()
        ? { sort: '-createdAt', q: undefined, city: undefined, state: undefined, mode: undefined }
        : { subject: undefined, placement: undefined, mode: undefined }),
});
self = list;
const f = list.state.filters;
const mode = computed(() => (f.mode === 'image' ? 'image' : 'artist'));
const lookups = useLookups();
const city = ref(f.city);
const zip = ref(f.zip);
const zipValid = (v) => v === '' || /^\d{5}$/.test(v);
const hasFilters = computed(() => Boolean(list.state.q || f.city || f.state || f.style || f.subject || f.placement || f.zip || f.miles));
function reset() {
    list.state.q = '';
    Object.assign(list.state.filters, { city: '', state: '', style: '', subject: '', placement: '', zip: '', miles: '' });
    city.value = '';
    zip.value = '';
}
function applyZip() {
    const z = zip.value.trim();
    if (zipValid(z) && z !== f.zip) f.zip = z;
}
function applyCity() {
    if (city.value.trim() !== f.city) f.city = city.value.trim();
}
// While the other mode's page is still shown, render the skeleton instead of mismatched tiles.
const lastMode = ref(mode.value);
watch(() => list.rows, () => (lastMode.value = mode.value));
const otherMode = computed(() => lastMode.value !== mode.value);
const results = computed(() => (otherMode.value ? [] : list.rows));

const opts = (rows) => (rows ?? []).map((s) => ({ value: String(s.id), label: s.title }));
const rate = (v) => `${money(v).replace(/\.00$/, '')}/hr`;
const years = (n) => `${n} yr${n === 1 ? '' : 's'}`;
const where = (a) => [[a.city, a.state].filter(Boolean).join(', '), a.distanceMiles != null ? `${a.distanceMiles} mi` : ''].filter(Boolean).join(' · ');
const TILE = 'card stagger group flex h-full flex-col overflow-hidden transition-shadow duration-200 hover:shadow-[var(--shadow-pop)]';
const failed = ref(new Set());
const covers = (images) => [...new Set((images ?? []).filter(Boolean))].filter((s) => !failed.value.has(s)).slice(0, 3);
const fail = (src) => (failed.value = new Set(failed.value).add(src));
function toPage(p) {
    list.setPage(p);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <PageHeader title="Find an artist" description="Browse artists or tattoo images on TattooMe and request a quote in a few taps." />
    <div class="mb-3">
        <Segmented v-model="list.state.filters.mode" label="Search mode" :options="[{ value: 'artist', label: 'Tattoo artist' }, { value: 'image', label: 'Tattoo image' }]" />
    </div>
    <ListToolbar>
        <SearchBox v-if="mode === 'artist'" v-model="list.state.q" placeholder="Artist or shop name" />
        <form method="post" class="w-full sm:w-36" @submit.prevent="applyZip">
            <Input v-model="zip" inputmode="numeric" maxlength="5" placeholder="ZIP code" aria-label="ZIP code" :invalid="!zipValid(zip)" @blur="applyZip">
                <template #leading><LocateFixed /></template>
            </Input>
        </form>
        <FilterSelect v-model="list.state.filters.miles" :label="`Within ${f.miles || DEFAULT_MILES[mode]} mi`" :options="MILES.map((m) => ({ value: m, label: `${m} miles${m === DEFAULT_MILES[mode] ? ' (default)' : ''}` }))" />
        <template v-if="mode === 'artist'">
            <form method="post" class="w-full sm:w-40" @submit.prevent="applyCity">
                <Input v-model="city" placeholder="City" aria-label="City" autocomplete="address-level2" maxlength="80" @blur="applyCity">
                    <template #leading><MapPin /></template>
                </Input>
            </form>
            <FilterSelect v-model="list.state.filters.state" label="State" :options="STATE_OPTIONS.map(([code, name]) => ({ value: code, label: name }))" />
        </template>
        <FilterSelect v-model="list.state.filters.style" label="Style" :options="opts(lookups?.styles)" />
        <template v-if="mode === 'image'">
            <FilterSelect v-model="list.state.filters.subject" label="Subject" :options="opts(lookups?.subjects)" />
            <FilterSelect v-model="list.state.filters.placement" label="Placement" :options="opts(lookups?.placements)" />
        </template>
        <Button v-if="hasFilters" variant="ghost" size="sm" @click="reset">Reset</Button>
    </ListToolbar>
    <p v-if="!zipValid(zip)" class="-mt-1 mb-3 text-xs text-danger">Enter a 5-digit ZIP code.</p>

    <div v-if="list.loading || otherMode" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div v-for="i in 6" :key="i" class="card overflow-hidden">
            <Skeleton :class="cn('rounded-none', mode === 'image' ? 'aspect-square' : 'aspect-[16/10]')" />
            <div class="px-4 pb-4">
                <div class="flex items-start gap-3">
                    <Skeleton :class="cn('relative shrink-0 rounded-full ring-4 ring-card', mode === 'image' ? 'mt-3 size-9' : '-mt-7 size-14')" />
                    <div class="flex-1 space-y-2 pt-3">
                        <Skeleton class="h-4 w-1/2" />
                        <Skeleton class="h-3 w-1/3" />
                    </div>
                </div>
                <div class="mt-3 flex gap-1.5">
                    <Skeleton class="h-5 w-16" />
                    <Skeleton class="h-5 w-20" />
                    <Skeleton class="h-5 w-14" />
                </div>
                <Skeleton class="mt-3 h-3 w-full" />
                <Skeleton class="mt-4 h-8 w-full" />
            </div>
        </div>
    </div>
    <div v-else-if="!results.length" class="card">
        <EmptyState
            :icon="SearchX"
            :title="mode === 'image' ? 'No tattoo images match' : 'No artists match'"
            :body="f.zip ? 'Try a larger distance, remove the style filter, or search a nearby ZIP code.' : 'Try another name, remove the style filter, or search a nearby city.'"
        >
            <template v-if="hasFilters" #action><Button variant="outline" size="sm" @click="reset">Clear filters</Button></template>
        </EmptyState>
    </div>
    <template v-else>
        <p class="mb-3 text-[13px] text-muted-foreground">
            Showing <span class="tabular font-medium text-foreground">{{ list.meta.total.toLocaleString() }}</span>
            {{ mode === 'image' ? `image${list.meta.total === 1 ? '' : 's'}` : `artist${list.meta.total === 1 ? '' : 's'}` }}{{ f.zip ? ` within ${f.miles || DEFAULT_MILES[mode]} miles of ${f.zip}` : '' }}
        </p>
        <div :class="cn('grid gap-4 transition-opacity sm:grid-cols-2 xl:grid-cols-3', list.fetching && 'opacity-60')">
            <template v-if="mode === 'image'">
                <article v-for="(w, i) in results" :key="w.id" :class="TILE" :style="{ '--i': i }">
                    <RouterLink :to="artistHref(w.artist.id)" tabindex="-1" aria-hidden="true" class="relative block aspect-square overflow-hidden bg-muted">
                        <img v-if="covers([w.imageUrl]).length" :src="w.imageUrl" :alt="w.title" loading="lazy" class="absolute inset-0 size-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]" @error="fail(w.imageUrl)" />
                        <div v-else class="cover-empty grid size-full place-items-center px-6 pb-4 text-center">
                            <div class="flex min-w-0 max-w-full flex-col items-center gap-2">
                                <span class="grid size-10 place-items-center rounded-full bg-card/80 text-primary shadow-sm ring-1 ring-[var(--card-border)]"><Brush class="size-[18px]" /></span>
                                <p class="max-w-full truncate text-sm font-semibold tracking-tight text-foreground/85">{{ w.title }}</p>
                                <p class="text-xs text-muted-foreground">Image unavailable</p>
                            </div>
                        </div>
                    </RouterLink>
                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-center gap-2.5">
                            <UserAvatar :name="w.artist.name" :src="w.artist.avatarUrl" class="size-9" />
                            <div class="min-w-0 flex-1">
                                <RouterLink :to="artistHref(w.artist.id)" :title="w.artist.name" class="flex w-fit min-w-0 max-w-full items-center gap-1 rounded-sm text-sm font-semibold leading-tight outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-primary">
                                    <span class="truncate">{{ w.artist.name }}</span>
                                    <span v-if="w.artist.certified" title="Certified artist" class="shrink-0 text-primary"><BadgeCheck class="size-4" /><span class="sr-only">Certified artist</span></span>
                                </RouterLink>
                                <p v-if="w.artist.shopName" class="truncate text-xs text-muted-foreground" :title="w.artist.shopName">{{ w.artist.shopName }}</p>
                            </div>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <Badge v-for="t in [w.style, w.subject, w.placement].filter(Boolean)" :key="t" class="max-w-full"><span class="truncate">{{ t }}</span></Badge>
                        </div>
                        <div class="mt-3 flex min-w-0 items-center justify-between gap-3 text-xs text-muted-foreground">
                            <span class="flex min-w-0 items-center gap-1" :title="where(w.artist) || undefined"><MapPin class="size-3.5 shrink-0" /><span class="truncate">{{ where(w.artist) || 'Location not listed' }}</span></span>
                            <span class="tabular shrink-0 whitespace-nowrap">
                                <template v-if="w.artist.hourlyRate">From <span class="font-semibold text-foreground">{{ rate(w.artist.hourlyRate) }}</span></template>
                                <template v-else>Rate on request</template>{{ w.artist.yearsInTrade ? ` · ${years(w.artist.yearsInTrade)}` : '' }}
                            </span>
                        </div>
                        <div class="mt-auto pt-4"><Button size="sm" class="w-full" :to="quoteNewHref(w.artist.id)">Get a quote</Button></div>
                    </div>
                </article>
            </template>
            <template v-else>
                <article v-for="(a, i) in results" :key="a.id" :class="TILE" :style="{ '--i': i }">
                    <RouterLink :to="artistHref(a.id)" tabindex="-1" aria-hidden="true" class="relative block aspect-[16/10] overflow-hidden bg-muted">
                        <div v-if="covers(a.coverImages).length" :class="cn('grid size-full gap-0.5 bg-card', covers(a.coverImages).length === 3 ? 'grid-cols-[3fr_2fr] grid-rows-2' : covers(a.coverImages).length === 2 ? 'grid-cols-2' : 'grid-cols-1')">
                            <div v-for="(src, j) in covers(a.coverImages)" :key="src" :class="cn('relative overflow-hidden bg-muted', covers(a.coverImages).length === 3 && j === 0 && 'row-span-2')">
                                <img :src="src" :alt="j === 0 ? `Work by ${a.name}` : ''" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04] motion-reduce:transition-none" @error="fail(src)" />
                            </div>
                        </div>
                        <div v-else class="cover-empty grid size-full place-items-center px-6 pb-4 text-center">
                            <div class="flex min-w-0 max-w-full flex-col items-center gap-2">
                                <span class="grid size-10 place-items-center rounded-full bg-card/80 text-primary shadow-sm ring-1 ring-[var(--card-border)]"><Brush class="size-[18px]" /></span>
                                <p class="max-w-full truncate text-sm font-semibold tracking-tight text-foreground/85" :title="a.shopName ?? a.name">{{ a.shopName ?? a.name }}</p>
                                <p class="text-xs text-muted-foreground">{{ a.coverImages.length ? 'Photos unavailable' : 'No work posted yet' }}</p>
                            </div>
                        </div>
                        <img v-if="a.shopLogoUrl" :src="a.shopLogoUrl" alt="" loading="lazy" class="absolute right-2.5 top-2.5 size-9 rounded-lg bg-card object-contain p-0.5 shadow-md ring-1 ring-[var(--card-border)]" />
                        <span v-if="a.artworkCount > 0" class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur-sm">
                            <Images class="size-3" /><span class="tabular">{{ a.artworkCount }}</span> {{ a.artworkCount === 1 ? 'work' : 'works' }}
                        </span>
                    </RouterLink>
                    <div class="flex flex-1 flex-col px-4 pb-4">
                        <div class="flex items-start gap-3">
                            <UserAvatar :name="a.name" :src="a.avatarUrl" class="relative -mt-7 size-14 shadow-md ring-4 ring-card" />
                            <div class="flex min-w-0 flex-1 pt-2.5">
                                <div class="min-w-0 flex-1">
                                    <RouterLink :to="artistHref(a.id)" :title="a.name" class="flex w-fit min-w-0 max-w-full items-center gap-1 rounded-sm text-[15px] font-semibold leading-tight outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-primary">
                                        <span class="truncate">{{ a.name }}</span>
                                        <span v-if="a.certified" title="Certified artist" class="shrink-0 text-primary"><BadgeCheck class="size-4" /><span class="sr-only">Certified artist</span></span>
                                    </RouterLink>
                                    <p class="mt-0.5 flex min-w-0 items-center gap-1 text-xs text-muted-foreground" :title="a.shopName ?? `@${a.username}`">
                                        <template v-if="a.shopName"><Store class="size-3 shrink-0" /><span class="truncate">{{ a.shopName }}</span></template>
                                        <span v-else class="truncate">@{{ a.username }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3.5">
                            <p v-if="!a.styles.length" class="text-xs text-muted-foreground">No styles listed</p>
                            <div v-else class="flex min-w-0 flex-wrap gap-1.5">
                                <Badge v-for="s in a.styles.slice(0, 3)" :key="s" class="max-w-[11rem]"><span class="truncate" :title="s">{{ s }}</span></Badge>
                                <Badge v-if="a.styles.length > 3" tone="info" class="tabular"><span :title="a.styles.slice(3).join(', ')">+{{ a.styles.length - 3 }}</span></Badge>
                            </div>
                        </div>
                        <div class="mt-3 border-t border-[var(--card-border)] pt-3">
                            <div class="flex min-w-0 items-center justify-between gap-3 text-xs text-muted-foreground">
                                <span class="flex min-w-0 items-center gap-1" :title="where(a) || undefined"><MapPin class="size-3.5 shrink-0" /><span class="truncate">{{ where(a) || 'Location not listed' }}</span></span>
                                <span class="tabular shrink-0 whitespace-nowrap">
                                    <template v-if="a.hourlyRate">From <span class="font-semibold text-foreground">{{ rate(a.hourlyRate) }}</span></template>
                                    <template v-else>Rate on request</template>{{ a.yearsInTrade ? ` · ${years(a.yearsInTrade)}` : '' }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
                            <Button variant="outline" size="sm" :to="artistHref(a.id)">View profile</Button>
                            <Button size="sm" :to="quoteNewHref(a.id)">Get a quote</Button>
                        </div>
                    </div>
                </article>
            </template>
        </div>
        <div class="card mt-4 overflow-hidden">
            <Pagination :meta="list.meta" @page="toPage" @page-size="list.setPageSize" />
        </div>
    </template>
</template>
