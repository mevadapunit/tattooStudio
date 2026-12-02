<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { BadgeCheck, ChevronLeft, ChevronRight, LocateFixed, MapPin, MapPinOff, Navigation, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { cn } from '@/lib/utils';
import { loadLeaflet } from '@/lib/public/scripts';
import { profileHref, writeParams } from '@/lib/public/artists';
import SitePage from '@/components/public/SitePage.vue';
import ListError from '@/components/public/ListError.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Input from '@/components/ui/Input.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/**
 * /artist-locator (tattoome-next components/site/artists/artist-locator.tsx): every artist on a map, or those within
 * 25–100 miles of a ZIP code or of the visitor's position ("Near me"). Pins and the list stay in step. The map is
 * Leaflet over OpenStreetMap tiles (no Google Maps package here).
 */
const route = useRoute();
const MILES = ['25', '50', '75', '100'];
const PAGE_SIZE = 10;
const qz = typeof route.query.zip_code === 'string' ? route.query.zip_code.trim() : '';
const qm = String(route.query.distance ?? '').replace(/\D/g, '');
const filter = ref({ zip: /^\d{5}$/.test(qz) ? qz : '', miles: MILES.includes(qm) ? qm : '', here: null });
const zip = ref(filter.value.zip);
const selected = ref(null);
const locating = ref(false);
const geoError = ref(null);
const page = ref(1);
const listEl = ref(null);

const data = ref(null);
const pending = ref(true);
const fetching = ref(false);
const error = ref(false);
let seq = 0;
async function load() {
    const mine = ++seq;
    fetching.value = true;
    error.value = false;
    const f = filter.value;
    writeParams({ zip_code: f.zip, distance: f.miles });
    try {
        const res = await api.get('/public/locator', { zip: f.zip || undefined, miles: f.miles || undefined, lat: f.here?.lat, lng: f.here?.lng });
        if (mine !== seq) return;
        data.value = res;
        page.value = 1;
    } catch {
        if (mine === seq) error.value = true;
    } finally {
        if (mine === seq) pending.value = fetching.value = false;
    }
}
watch(filter, load, { deep: true, immediate: true });

const artists = computed(() => data.value?.artists ?? []);
const spotOf = (a) => (a.lat != null && a.lng != null ? `${a.lat.toFixed(5)},${a.lng.toFixed(5)}` : null);
const pins = computed(() => {
    const groups = new Map();
    for (const a of artists.value) {
        const key = spotOf(a);
        if (!key) continue;
        const g = groups.get(key);
        if (g) g.count++;
        else groups.set(key, { key, lat: a.lat, lng: a.lng, count: 1, label: a.name });
    }
    return [...groups.values()];
});
const here = computed(() => (selected.value ? artists.value.filter((a) => spotOf(a) === selected.value) : []));
const pages = computed(() => Math.max(1, Math.ceil(artists.value.length / PAGE_SIZE)));
const curPage = computed(() => Math.min(page.value, pages.value));
const shown = computed(() => artists.value.slice((curPage.value - 1) * PAGE_SIZE, curPage.value * PAGE_SIZE));
const unplaced = computed(() => artists.value.filter((a) => a.lat == null || a.lng == null).length);
const radius = computed(() => filter.value.miles || '50');
const searching = computed(() => !!(filter.value.zip || filter.value.here));
const zipValid = computed(() => zip.value === '' || /^\d{5}$/.test(zip.value));
const milesModel = computed({ get: () => filter.value.miles, set: (v) => ((filter.value = { ...filter.value, miles: v }), (selected.value = null)) });

function applyZip() {
    const z = zip.value.trim();
    if (z !== '' && !/^\d{5}$/.test(z)) return;
    if (z === filter.value.zip && !filter.value.here) return;
    filter.value = { ...filter.value, zip: z, here: null };
    selected.value = null;
}
function nearMe() {
    if (!('geolocation' in navigator)) return (geoError.value = "Your browser can't share its location. Enter a ZIP code instead.");
    locating.value = true;
    geoError.value = null;
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            locating.value = false;
            zip.value = '';
            selected.value = null;
            // Rounded to ~1 km: enough to find artists nearby, never the exact address.
            const r = (v) => Math.round(v * 100) / 100;
            filter.value = { zip: '', miles: filter.value.miles || '25', here: { lat: r(pos.coords.latitude), lng: r(pos.coords.longitude) } };
        },
        () => {
            locating.value = false;
            geoError.value = 'Unable to detect your location. Enter a ZIP code instead.';
        },
        { enableHighAccuracy: false, timeout: 10_000, maximumAge: 300_000 },
    );
}
function clear() {
    filter.value = { zip: '', miles: '', here: null };
    zip.value = '';
    selected.value = null;
    geoError.value = null;
}
function pick(key) {
    selected.value = key === selected.value ? null : key;
}
watch(selected, async (k) => {
    if (!k) return;
    const at = artists.value.findIndex((a) => spotOf(a) === k);
    if (at >= 0) page.value = Math.floor(at / PAGE_SIZE) + 1;
    await nextTick();
    const list = listEl.value;
    const row = list?.querySelector(`[data-spot="${CSS.escape(k)}"]`);
    if (!list || !row || list.scrollHeight <= list.clientHeight) return;
    if (row.offsetTop < list.scrollTop || row.offsetTop + row.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTo({ top: Math.max(0, row.offsetTop - 8), behavior: 'smooth' });
});
function goPage(p) {
    page.value = p;
    listEl.value?.scrollTo({ top: 0 });
    const top = listEl.value?.getBoundingClientRect().top;
    if (top != null && top < 80) window.scrollBy({ top: top - 96, behavior: 'smooth' });
}
const pageList = computed(() => {
    const keep = [...new Set([1, pages.value, curPage.value - 1, curPage.value, curPage.value + 1].filter((p) => p >= 1 && p <= pages.value))].sort((a, b) => a - b);
    const out = [];
    let prev = 0;
    for (const p of keep) {
        if (p - prev > 1) out.push('gap');
        out.push(p);
        prev = p;
    }
    return out;
});
const place = (a) => a.address || [a.city, a.state].filter(Boolean).join(', ') || 'Location not listed';
const money = (v) => `$${Number(v).toLocaleString('en-US', { maximumFractionDigits: 2 })}`;

// ── Map (Leaflet) ──
const mapEl = ref(null);
const mapFailed = ref(false);
let L = null;
let map = null;
let layer = null;
const US = [39.5, -98.35];
function pinIcon(p, active) {
    const fill = active ? '#c9a24b' : '#3b82f6';
    return L.divIcon({
        className: '',
        iconSize: [30, 40],
        iconAnchor: [15, 38],
        html: `<svg width="30" height="40" viewBox="0 0 30 40" aria-hidden="true"><path d="M15 39s13-13.4 13-24A13 13 0 0 0 2 15c0 10.6 13 24 13 24Z" fill="${fill}" stroke="#fff" stroke-width="2"/>${p.count > 1 ? `<text x="15" y="19" text-anchor="middle" font-size="12" font-weight="700" fill="#fff" font-family="sans-serif">${p.count}</text>` : '<circle cx="15" cy="15" r="5" fill="#fff"/>'}</svg>`,
    });
}
let lastFit = '';
function draw() {
    if (!map) return;
    layer.clearLayers();
    for (const p of pins.value) {
        const m = L.marker([p.lat, p.lng], { icon: pinIcon(p, p.key === selected.value), title: p.count > 1 ? `${p.count} artists at this location` : p.label });
        m.on('click', () => pick(p.key));
        layer.addLayer(m);
    }
    const fitKey = JSON.stringify(filter.value) + ':' + pins.value.length;
    if (fitKey === lastFit) return;
    lastFit = fitKey;
    if (pins.value.length === 1) map.setView([pins.value[0].lat, pins.value[0].lng], 11);
    else if (pins.value.length) map.fitBounds(L.latLngBounds(pins.value.map((p) => [p.lat, p.lng])), { padding: [40, 40], maxZoom: 13 });
    else map.setView(US, 4);
}
watch([pins, selected], draw);
watch(selected, (k) => {
    const p = pins.value.find((x) => x.key === k);
    if (p && map) map.panTo([p.lat, p.lng]);
});
onMounted(async () => {
    try {
        L = await loadLeaflet();
        await nextTick();
        if (!mapEl.value) return;
        map = L.map(mapEl.value, { scrollWheelZoom: false, worldCopyJump: true }).setView(US, 4);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' })
            .on('tileloadstart', (e) => (e.tile.dataset.fallback = 'own'))
            .addTo(map);
        layer = L.layerGroup().addTo(map);
        draw();
    } catch {
        mapFailed.value = true;
    }
});
onBeforeUnmount(() => {
    map?.remove();
    map = null;
});
</script>

<template>
    <SitePage
        path="artist-locator"
        title="Find a Tattoo Artist Near You"
        intro="Connect with America's finest tattoo artists. Search a ZIP code or use your location, then browse portfolios and book your next piece."
        fallback-description="Find tattoo artists near you on the map: search by ZIP code and distance, or use your location, then open an artist's portfolio."
    >
        <div class="space-y-4">
            <div class="card p-3 sm:p-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <form method="post" class="flex w-full gap-2 sm:w-auto" @submit.prevent="applyZip">
                        <Input
                            :model-value="zip"
                            inputmode="numeric"
                            maxlength="5"
                            placeholder="ZIP code"
                            aria-label="ZIP code"
                            :invalid="!zipValid"
                            class="sm:w-36"
                            @update:model-value="zip = String($event).replace(/\D/g, '').slice(0, 5)"
                        >
                            <template #leading><LocateFixed /></template>
                        </Input>
                        <Button type="submit" :disabled="!zipValid">Search</Button>
                    </form>
                    <div class="flex flex-wrap items-center gap-2">
                        <FilterSelect v-model="milesModel" :label="`Within ${radius} mi`" :options="MILES.map((m) => ({ value: m, label: `${m} miles${m === '50' ? ' (default)' : ''}` }))" />
                        <Button variant="outline" size="sm" :loading="locating" loading-text="Locating" @click="nearMe"><Navigation /> Near me</Button>
                        <Button v-if="searching" variant="ghost" size="sm" @click="clear">Show all artists</Button>
                    </div>
                </div>
                <p v-if="!zipValid" class="mt-2 text-xs text-danger">Enter a 5-digit ZIP code.</p>
                <p v-if="geoError" class="mt-2 text-xs text-danger">{{ geoError }}</p>
            </div>

            <ListError v-if="error && !data" what="the artist map" @retry="load" />
            <div v-else class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
                <div class="card relative overflow-hidden lg:sticky lg:top-20 lg:self-start">
                    <div ref="mapEl" class="h-[min(60vh,380px)] w-full bg-muted sm:h-[460px] lg:h-[620px]" aria-label="Map of artists" />
                    <div v-if="pending" class="absolute inset-0 z-[500] grid place-items-center bg-muted/60 text-sm text-muted-foreground backdrop-blur-[1px]">Loading map…</div>
                    <div v-if="mapFailed" class="absolute inset-0 z-[500] grid place-items-center bg-muted p-6 text-center text-sm text-muted-foreground">The map couldn't load. The list still shows every artist.</div>
                    <!-- The selected pin's artists (Laravel's info window): one artist in full, several as a short list. -->
                    <div v-if="here.length" class="absolute inset-x-3 bottom-6 z-[600] animate-fade-in rounded-xl border bg-card p-3 shadow-[var(--shadow-pop)] sm:right-auto sm:left-3 sm:w-80" @pointerdown.stop>
                        <button type="button" class="absolute top-2 right-2 grid size-7 place-items-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground" aria-label="Close" @click="selected = null"><X class="size-4" /></button>
                        <div v-if="here.length === 1" class="pr-6">
                            <div class="flex items-center gap-2.5">
                                <UserAvatar :name="here[0].name" :src="here[0].avatarUrl" class="size-11" />
                                <div class="min-w-0">
                                    <p class="flex items-center gap-1 text-sm font-semibold"><span class="truncate">{{ here[0].name }}</span><BadgeCheck v-if="here[0].certified" class="size-4 shrink-0 text-primary" aria-label="Certified artist" /></p>
                                    <p v-if="here[0].shopName" class="truncate text-xs text-muted-foreground">{{ here[0].shopName }}</p>
                                </div>
                            </div>
                            <p class="mt-2 line-clamp-2 text-xs text-muted-foreground">{{ place(here[0]) }}</p>
                            <p class="tabular mt-1.5 text-xs text-muted-foreground">
                                <template v-if="here[0].hourlyRate">Starting at <span class="font-semibold text-foreground">{{ money(here[0].hourlyRate) }}/hr</span></template>
                                <template v-else>Rate on request</template>
                                {{ here[0].yearsInTrade ? ` · ${here[0].yearsInTrade} yr${here[0].yearsInTrade === 1 ? '' : 's'} in trade` : '' }}
                            </p>
                            <Button size="sm" class="mt-3 w-full" :to="profileHref(here[0].username)">View artist</Button>
                        </div>
                        <div v-else>
                            <p class="pr-8 text-sm font-semibold">Artists at this location ({{ here.length }})</p>
                            <ul class="mt-2 max-h-52 divide-y overflow-y-auto">
                                <li v-for="a in here" :key="a.ref">
                                    <RouterLink :to="profileHref(a.username)" class="flex items-center gap-2.5 py-2 hover:text-primary">
                                        <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-8" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium">{{ a.name }}</span>
                                            <span v-if="a.shopName" class="block truncate text-xs text-muted-foreground">{{ a.shopName }}</span>
                                        </span>
                                        <ChevronRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                                    </RouterLink>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="min-w-0">
                    <div class="mb-2 flex items-baseline justify-between gap-2 px-1">
                        <h2 class="text-sm font-semibold">{{ searching ? (filter.here ? `Near you · ${radius} mi` : `Near ${filter.zip} · ${radius} mi`) : 'All artists' }}</h2>
                        <span v-if="data" class="tabular text-xs text-muted-foreground">{{ artists.length.toLocaleString() }} artist{{ artists.length === 1 ? '' : 's' }}</span>
                    </div>
                    <div v-if="pending" class="card divide-y">
                        <div v-for="i in 5" :key="i" class="flex items-center gap-3 p-3">
                            <Skeleton class="size-10 rounded-full" />
                            <div class="flex-1 space-y-2"><Skeleton class="h-4 w-1/2" /><Skeleton class="h-3 w-3/4" /></div>
                        </div>
                    </div>
                    <div v-else-if="!artists.length" class="card">
                        <EmptyState
                            :icon="MapPinOff"
                            :title="searching ? 'No artists in this area' : 'No artists on the map yet'"
                            :body="searching ? (Number(radius) < 100 ? 'Try a larger distance or a nearby ZIP code.' : 'Try a nearby ZIP code. We\'re always adding more artists.') : 'Check back soon.'"
                        >
                            <template v-if="searching && Number(radius) < 100" #action>
                                <Button variant="outline" size="sm" @click="filter = { ...filter, miles: '100' }">Search within 100 miles</Button>
                            </template>
                        </EmptyState>
                    </div>
                    <template v-else>
                        <ul ref="listEl" :class="cn('card relative max-h-none divide-y overflow-hidden lg:max-h-[586px] lg:overflow-y-auto', fetching && 'opacity-60')">
                            <li v-for="a in shown" :key="a.ref" :data-spot="spotOf(a) ?? undefined" :class="cn('relative flex items-start gap-3 p-3 transition-colors', spotOf(a) && spotOf(a) === selected ? 'bg-primary-soft/60' : 'hover:bg-[var(--row-hover)]')">
                                <span v-if="spotOf(a) && spotOf(a) === selected" class="absolute inset-y-0 left-0 w-0.5 bg-accent" aria-hidden="true" />
                                <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-10" />
                                <div class="min-w-0 flex-1">
                                    <RouterLink :to="profileHref(a.username)" class="flex w-fit max-w-full items-center gap-1 text-sm font-semibold hover:text-primary">
                                        <span class="truncate">{{ a.name }}</span>
                                        <BadgeCheck v-if="a.certified" class="size-4 shrink-0 text-primary" aria-label="Certified artist" />
                                    </RouterLink>
                                    <p v-if="a.shopName" class="truncate text-xs text-muted-foreground">{{ a.shopName }}</p>
                                    <p class="mt-1 flex items-start gap-1 text-xs text-muted-foreground">
                                        <MapPin class="mt-px size-3 shrink-0" aria-hidden="true" />
                                        <span class="line-clamp-2">{{ place(a) }}<span v-if="a.distanceMiles != null" class="tabular font-medium text-foreground"> · {{ a.distanceMiles }} mi</span></span>
                                    </p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        <Badge v-for="s in a.styles.slice(0, 2)" :key="s" class="max-w-[9rem]"><span class="truncate">{{ s }}</span></Badge>
                                        <Badge v-if="a.styles.length > 2" tone="info" class="tabular"><span :title="a.styles.slice(2).join(', ')">+{{ a.styles.length - 2 }}</span></Badge>
                                    </div>
                                </div>
                                <button v-if="spotOf(a)" type="button" :aria-pressed="spotOf(a) === selected" class="grid size-8 shrink-0 place-items-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground" :aria-label="`Show ${a.name} on the map`" title="Show on map" @click="pick(spotOf(a))">
                                    <MapPin class="size-4" />
                                </button>
                            </li>
                        </ul>
                        <nav v-if="pages > 1" aria-label="Artist list pages" class="mt-3 flex flex-wrap items-center justify-between gap-2 px-1">
                            <p class="tabular text-xs text-muted-foreground">Showing {{ (curPage - 1) * PAGE_SIZE + 1 }}–{{ Math.min(curPage * PAGE_SIZE, artists.length) }} of {{ artists.length.toLocaleString() }}</p>
                            <div class="flex items-center gap-1">
                                <Button variant="outline" size="sm" class="h-8 px-2" :disabled="curPage <= 1" aria-label="Previous page" @click="goPage(curPage - 1)"><ChevronLeft class="size-4" /></Button>
                                <template v-for="(p, i) in pageList" :key="`${p}-${i}`">
                                    <span v-if="p === 'gap'" class="px-1 text-xs text-muted-foreground">…</span>
                                    <Button v-else :variant="p === curPage ? 'primary' : 'outline'" size="sm" class="tabular h-8 min-w-8 px-2" :aria-current="p === curPage ? 'page' : undefined" @click="goPage(p)">{{ p }}</Button>
                                </template>
                                <Button variant="outline" size="sm" class="h-8 px-2" :disabled="curPage >= pages" aria-label="Next page" @click="goPage(curPage + 1)"><ChevronRight class="size-4" /></Button>
                            </div>
                        </nav>
                        <p v-if="unplaced > 0" class="mt-2 px-1 text-xs text-muted-foreground">{{ unplaced }} artist{{ unplaced === 1 ? ' has' : 's have' }} no map position yet and {{ unplaced === 1 ? 'is' : 'are' }} listed only.</p>
                    </template>
                </div>
            </div>
        </div>
    </SitePage>
</template>
