<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { Check, MapPin, ScanSearch, Search, SearchX, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { cn } from '@/lib/utils';
import { useRequest } from '@/composables/useRequest';
import { writeParams } from '@/lib/public/artists';
import SitePage from '@/components/public/SitePage.vue';
import DirectoryCard from '@/components/public/DirectoryCard.vue';
import ListError from '@/components/public/ListError.vue';
import LoadMore from '@/components/public/LoadMore.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * /artist-profile (tattoome-next components/site/artists/artist-directory.tsx): find a tattoo artist (name, style,
 * ZIP + miles) or browse tattoo images (style, subject, placement, artist, ZIP + miles), 12 at a time with
 * "Load more". Filters live in the address under Laravel's own names.
 */
const route = useRoute();
const MILES = ['25', '50', '75', '100'];
const DEFAULT_MILES = { artist: '50', image: '100' };
const PAGE_SIZE = 12;
const q1 = (k) => (typeof route.query[k] === 'string' ? route.query[k] : '');
const idOf = (v) => (/^\d{1,9}$/.test(v) ? v : '');
const EMPTY = { mode: 'artist', name: '', style: '', subject: '', placement: '', zip: '', miles: '' };
const urlName = (q1('artist_name') || q1('q')).trim();
const urlZip = q1('zip_code').trim();
const urlMiles = q1('distance').replace(/\D/g, '');
const f = reactive({
    mode: q1('filter_type') === 'image' ? 'image' : 'artist',
    name: /^\d+$/.test(urlName) ? '' : urlName.slice(0, 80),
    style: (q1('style') || q1('image_style')).trim().slice(0, 80),
    subject: idOf(q1('subject') || q1('image_subject')),
    placement: idOf(q1('placement') || q1('image_placement')),
    zip: /^\d{5}$/.test(urlZip) ? urlZip : '',
    miles: MILES.includes(urlMiles) ? urlMiles : '',
});
const zip = ref(f.zip);
const lookups = useRequest(() => api.get('/public/lookups'));
const styles = computed(() => lookups.data.value?.styles ?? []);
const slug = (v) => v.toLowerCase().replace(/&/g, 'and').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
// `style` from a link may be a title or slug (the AI analyzer links "?style=Black%20%26%20Grey"): match it to the catalogue.
const styleId = computed(() =>
    !f.style || /^\d{1,9}$/.test(f.style) ? f.style : String(styles.value.find((x) => x.title.toLowerCase() === f.style.toLowerCase() || slug(x.title) === slug(f.style))?.id ?? ''),
);
const styleWaiting = computed(() => !!f.style && !styleId.value && lookups.loading.value);

const query = computed(() => ({
    q: f.name.trim() || undefined,
    style: styleId.value || undefined,
    zip: f.zip || undefined,
    miles: f.miles || undefined,
    ...(f.mode === 'image' ? { subject: f.subject || undefined, placement: f.placement || undefined } : {}),
}));

const items = ref([]);
const meta = ref(null);
const loadedMode = ref(null);
const pending = ref(true);
const fetching = ref(false);
const more = ref(false);
const error = ref(false);
let seq = 0;
async function load(page = 1) {
    const mine = ++seq;
    const mode = f.mode;
    page === 1 ? (fetching.value = true) : (more.value = true);
    error.value = false;
    try {
        const res = await api.get(mode === 'image' ? '/public/artists/images' : '/public/artists', { ...query.value, page, pageSize: PAGE_SIZE });
        if (mine !== seq) return;
        items.value = page === 1 ? res.data : [...items.value, ...res.data];
        meta.value = res.meta;
        loadedMode.value = mode;
    } catch {
        if (mine === seq) error.value = true;
    } finally {
        if (mine === seq) pending.value = fetching.value = more.value = false;
    }
}
watch(
    [query, () => f.mode, styleWaiting],
    () => {
        writeParams({
            filter_type: f.mode === 'image' ? 'image' : '',
            artist_name: f.name.trim(),
            style: styleId.value || f.style,
            subject: f.mode === 'image' ? f.subject : '',
            placement: f.mode === 'image' ? f.placement : '',
            zip_code: f.zip,
            distance: f.miles,
        });
        if (!styleWaiting.value) load(1);
    },
    { immediate: true, deep: true },
);

const zipValid = computed(() => zip.value === '' || /^\d{5}$/.test(zip.value));
function applyZip() {
    const z = zip.value.trim();
    if ((/^\d{5}$/.test(z) || z === '') && z !== f.zip) f.zip = z;
}
const hasFilters = computed(() => !!(f.name.trim() || styleId.value || f.zip || f.miles || (f.mode === 'image' && (f.subject || f.placement))));
function reset() {
    Object.assign(f, { ...EMPTY, mode: f.mode });
    zip.value = '';
}
const shown = computed(() => (loadedMode.value === f.mode ? items.value : []));
const total = computed(() => (loadedMode.value === f.mode ? meta.value?.total ?? 0 : 0));
const titleOf = (list, id) => list?.find((s) => String(s.id) === id)?.title ?? '…';
const radius = computed(() => f.miles || DEFAULT_MILES[f.mode]);
const chips = computed(() =>
    [
        f.name.trim() && { key: 'name', label: `${f.mode === 'image' ? 'Artist' : 'Name'}: ${f.name.trim()}`, remove: () => (f.name = '') },
        styleId.value && { key: 'style', label: `Style: ${titleOf(styles.value, styleId.value)}`, remove: () => (f.style = '') },
        f.mode === 'image' && f.subject && { key: 'subject', label: `Subject: ${titleOf(lookups.data.value?.subjects, f.subject)}`, remove: () => (f.subject = '') },
        f.mode === 'image' && f.placement && { key: 'placement', label: `Placement: ${titleOf(lookups.data.value?.placements, f.placement)}`, remove: () => (f.placement = '') },
        f.zip && { key: 'zip', label: `ZIP: ${f.zip}`, remove: () => ((f.zip = ''), (zip.value = '')) },
    ].filter(Boolean),
);
// Legacy "no results" ladder: widen the radius, drop the style / placement / subject, then give up.
const suggestion = computed(() =>
    f.zip && Number(radius.value) < 100
        ? { label: 'Search within 100 miles', run: () => (f.miles = '100') }
        : styleId.value
          ? { label: 'Remove the style filter', run: () => (f.style = '') }
          : f.mode === 'image' && f.placement
            ? { label: 'Remove the placement filter', run: () => (f.placement = '') }
            : f.mode === 'image' && f.subject
              ? { label: 'Remove the subject filter', run: () => (f.subject = '') }
              : null,
);
const field = 'h-11 w-full rounded-md border border-white/15 bg-[#141414] px-3 text-[14px] text-white outline-none transition focus:border-[var(--tm-acc,#c9a24b)]';
const label = 'mb-1.5 block text-[13px] font-medium text-white';
const TYPES = [
    { mode: 'artist', bg: '/spa/brand/search/artist-bg.png', art: '/spa/brand/search/map.png', artClass: 'w-[110px] rounded-md', icon: MapPin, title: 'Tattoo Artist', text: 'Find artists by zip code, style, distance, or name.' },
    { mode: 'image', bg: '/spa/brand/search/image-bg.png', art: '/spa/brand/search/tattoo-photos.png', artClass: 'w-[96px]', icon: ScanSearch, title: 'Tattoo Image', text: 'Find Tattoo images style, placement, or subject matter.' },
];
function setMiles(v) {
    f.miles = v === DEFAULT_MILES[f.mode] ? '' : v;
}
</script>

<template>
    <SitePage path="artist-profile" title="Find Your Perfect Tattoo Artist" intro="Browse portfolios, compare styles and request a quote from tattoo artists near you." fallback-description="Browse TattooMe tattoo artists by name, style and distance from your ZIP code, or search tattoo images by style, subject and placement. Compare portfolios and request a quote.">
        <div class="tm-dir mx-auto max-w-[1040px]">
            <!-- Laravel's "Search Filter" panel: active filters, search type cards, then the fields. -->
            <section aria-labelledby="dir-filter" class="rounded-2xl border border-white/15 bg-[#1b1b1b]">
                <div class="flex flex-wrap items-start justify-between gap-3 px-5 pt-6 pb-5">
                    <div class="min-w-0">
                        <h2 id="dir-filter" class="tm-dir-title text-[22px] text-white">Search Filter</h2>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="inline-flex h-8 items-center gap-2 rounded-full border border-white/30 px-3 text-[13px] text-white">
                                Distance: {{ radius }} Miles
                                <button v-if="f.miles" type="button" :aria-label="`Remove Distance: ${radius} Miles`" class="-mr-1 grid size-5 place-items-center rounded-full hover:bg-white/15" @click="f.miles = ''"><X class="size-3.5" /></button>
                            </span>
                            <span v-for="c in chips" :key="c.key" class="inline-flex h-8 items-center gap-2 rounded-full border border-white/30 px-3 text-[13px] text-white">
                                {{ c.label }}
                                <button type="button" :aria-label="`Remove ${c.label}`" class="-mr-1 grid size-5 place-items-center rounded-full hover:bg-white/15" @click="c.remove()"><X class="size-3.5" /></button>
                            </span>
                        </div>
                    </div>
                    <button type="button" class="text-[14px] text-white underline underline-offset-4 hover:text-[var(--tm-acc,#c9a24b)]" @click="reset">Reset</button>
                </div>
                <div class="border-t border-white/10 px-5 pt-6 pb-7">
                    <p class="text-[14px] font-medium text-white">Search Type</p>
                    <p class="mt-0.5 text-[13px] text-white/60">Choose how you want to search</p>
                    <div class="mt-4 grid items-center gap-3 md:grid-cols-[1fr_auto_1fr]">
                        <template v-for="(t, i) in TYPES" :key="t.mode">
                            <span v-if="i === 1" aria-hidden="true" class="mx-auto grid size-8 place-items-center rounded-full border border-white/25 text-[11px] text-white/70">OR</span>
                            <button
                                type="button"
                                :aria-pressed="f.mode === t.mode"
                                :class="cn('relative flex min-h-[150px] w-full items-center overflow-hidden rounded-2xl border bg-black bg-cover bg-right text-left transition', f.mode === t.mode ? 'border-[var(--tm-acc,#c9a24b)] shadow-[0_0_0_1px_var(--tm-acc,#c9a24b)]' : 'border-white/15 hover:border-white/40')"
                                :style="{ backgroundImage: `url(${t.bg})` }"
                                @click="f.mode = t.mode"
                            >
                                <span class="relative z-[1] flex max-w-[52%] flex-col gap-1.5 p-6 sm:max-w-[46%]">
                                    <span class="mb-2 grid size-9 place-items-center rounded-full bg-white/15 text-white"><component :is="t.icon" class="size-4" /></span>
                                    <span class="text-[15px] font-semibold text-white">{{ t.title }}</span>
                                    <span class="text-[13px] leading-snug text-white/65">{{ t.text }}</span>
                                </span>
                                <img :src="t.art" alt="" :class="cn('pointer-events-none absolute top-1/2 left-[52%] hidden -translate-y-1/2 shadow-lg sm:block', t.artClass)" />
                                <span v-if="f.mode === t.mode" class="absolute right-3 bottom-3 grid size-7 place-items-center rounded-full border-2 border-white text-white"><Check class="size-4" /></span>
                            </button>
                        </template>
                    </div>

                    <form
                        method="post"
                        :class="cn('mt-6 grid gap-3 sm:grid-cols-2', f.mode === 'image' ? 'lg:grid-cols-[1fr_1fr_1fr_1fr_1.1fr_1.5fr]' : 'lg:grid-cols-[1fr_1fr_1.6fr_2fr]')"
                        @submit.prevent="applyZip"
                    >
                        <label class="min-w-0">
                            <span :class="label">Artist Name</span>
                            <input v-model="f.name" maxlength="80" placeholder="Select Artist" :class="field" />
                        </label>
                        <label class="min-w-0">
                            <span :class="label">Tattoo Style</span>
                            <select :value="styleId" :class="field" @change="f.style = $event.target.value">
                                <option value="">Tattoo Style</option>
                                <option v-for="s in styles" :key="s.id" :value="String(s.id)">{{ s.title }}</option>
                            </select>
                        </label>
                        <template v-if="f.mode === 'image'">
                            <label class="min-w-0">
                                <span :class="label">Subject</span>
                                <select v-model="f.subject" :class="field">
                                    <option value="">Subject</option>
                                    <option v-for="s in lookups.data.value?.subjects ?? []" :key="s.id" :value="String(s.id)">{{ s.title }}</option>
                                </select>
                            </label>
                            <label class="min-w-0">
                                <span :class="label">Placement</span>
                                <select v-model="f.placement" :class="field">
                                    <option value="">Placement</option>
                                    <option v-for="s in lookups.data.value?.placements ?? []" :key="s.id" :value="String(s.id)">{{ s.title }}</option>
                                </select>
                            </label>
                        </template>
                        <label class="min-w-0">
                            <span :class="label">Distance</span>
                            <select :value="f.miles || DEFAULT_MILES[f.mode]" :class="field" @change="setMiles($event.target.value)">
                                <option v-for="m in MILES" :key="m" :value="m">{{ m }} Miles</option>
                            </select>
                        </label>
                        <div class="min-w-0">
                            <label for="dir-zip" :class="label">Zip Code</label>
                            <div class="flex">
                                <input
                                    id="dir-zip"
                                    :value="zip"
                                    inputmode="numeric"
                                    maxlength="5"
                                    placeholder="Zip code"
                                    :aria-invalid="!zipValid || undefined"
                                    :class="cn(field, 'rounded-r-none')"
                                    @input="zip = $event.target.value.replace(/\D/g, '').slice(0, 5); $event.target.value = zip"
                                />
                                <button type="submit" aria-label="Search" class="grid h-11 w-12 shrink-0 place-items-center rounded-r-md bg-white text-[#111] transition hover:bg-[var(--tm-acc,#c9a24b)]"><Search class="size-4" /></button>
                            </div>
                        </div>
                    </form>
                    <p v-if="!zipValid" class="mt-2 text-xs text-red-400">Enter a 5-digit ZIP code.</p>
                </div>
            </section>

            <h2 class="tm-dir-title mt-10 mb-4 text-[18px] text-white" aria-live="polite">
                Showing <strong>{{ pending ? '…' : total.toLocaleString() }}</strong>
                {{ f.mode === 'image' ? (total === 1 ? 'Image' : 'Images') : total === 1 ? 'Result' : 'Results' }}
            </h2>

            <ListError v-if="error && !shown.length" :what="f.mode === 'image' ? 'tattoo images' : 'artists'" @retry="load(1)" />
            <div v-else-if="pending || (!shown.length && fetching)" class="grid grid-cols-1 gap-5 min-[480px]:grid-cols-2 md:grid-cols-3 lg:grid-cols-4" aria-busy="true" aria-label="Loading">
                <div v-for="i in 8" :key="i" class="overflow-hidden rounded-2xl border border-white/15 bg-black">
                    <Skeleton :class="['rounded-none', f.mode === 'image' ? 'aspect-square' : 'aspect-[5/4]']" />
                    <div class="space-y-2 p-4">
                        <Skeleton class="h-4 w-2/3" />
                        <Skeleton class="h-3 w-1/2" />
                        <Skeleton class="h-3 w-3/4" />
                        <Skeleton class="mt-3 h-5 w-full" />
                    </div>
                </div>
            </div>
            <div v-else-if="!shown.length" class="rounded-2xl border border-white/15 bg-[#1b1b1b]">
                <EmptyState
                    :icon="SearchX"
                    :title="f.mode === 'image' ? 'No tattoo images match' : 'No artists match'"
                    :body="suggestion ? 'Try widening your search.' : hasFilters ? 'No results found. We\'re always adding more artists to TattooMe.' : 'No artists have joined yet. Check back soon.'"
                >
                    <template v-if="suggestion || hasFilters" #action>
                        <Button v-if="suggestion" variant="outline" size="sm" @click="suggestion.run()">{{ suggestion.label }}</Button>
                        <Button v-else variant="outline" size="sm" @click="reset">Clear filters</Button>
                    </template>
                </EmptyState>
            </div>
            <template v-else>
                <div :class="cn('grid grid-cols-1 gap-5 transition-opacity min-[480px]:grid-cols-2 md:grid-cols-3 lg:grid-cols-4', fetching && 'opacity-60')">
                    <template v-if="f.mode === 'image'">
                        <DirectoryCard v-for="w in shown" :key="w.ref" :artist="w.artist" :image="w" />
                    </template>
                    <template v-else>
                        <DirectoryCard v-for="a in shown" :key="a.ref" :artist="a" />
                    </template>
                </div>
                <LoadMore :shown="shown.length" :total="total" :noun="f.mode === 'image' ? ['image', 'images'] : ['artist', 'artists']" :has-more="(meta?.page ?? 1) < (meta?.pageCount ?? 1)" :loading="more" @more="load((meta?.page ?? 1) + 1)" />
            </template>
        </div>
    </SitePage>
</template>
