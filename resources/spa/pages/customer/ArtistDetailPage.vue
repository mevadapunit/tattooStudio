<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowLeft, BadgeCheck, Check, ChevronLeft, ChevronRight, Clock, ExternalLink, Globe, ImageOff, Images, Mail, MapPin, MessageSquareQuote, Phone, Plane, Rotate3d, ShieldCheck, Star, Store, Video, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { cn, money } from '@/lib/utils';
import { useRequest } from '@/composables/useRequest';
import { quoteNewHref } from '@/lib/customer/constants';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';
import ProfileBanner from '@/components/customer/ProfileBanner.vue';

/** Artist profile inside the customer panel: gallery, shop, amenities, hours, travel, "Request a quote". */
const props = defineProps({ id: { type: String, required: true } });
const r = useRequest(() => api.get(`/customer/artists/${encodeURIComponent(props.id)}`), { deps: () => props.id });
const a = computed(() => r.data.value);
const quoteHref = computed(() => quoteNewHref(a.value?.id));
const todayIdx = (new Date().getDay() + 6) % 7;

const hhmm = (v) => {
    if (!v) return '';
    const [h, m] = v.split(':').map(Number);
    return new Date(2000, 0, 1, h, m).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
};
const instaUrl = (h) => (h.startsWith('http') ? h : `https://instagram.com/${h.replace(/^@/, '')}`);
const phoneLabel = (p) => {
    const d = String(p).replace(/\D/g, '');
    return d.length === 10 ? `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}` : p;
};
const socials = computed(() => {
    const c = a.value?.contact;
    if (!c) return [];
    return [
        ['Facebook', c.facebook, 'facebook.com'],
        ['YouTube', c.youtube, 'youtube.com'],
        ['X / Twitter', c.twitter, 'x.com'],
        ['Yelp', c.yelp, 'yelp.com/biz'],
        ['Google', c.googleMap, null],
    ].flatMap(([label, v, host]) => {
        const raw = v?.trim();
        if (!raw) return [];
        const href = /^https?:\/\//i.test(raw) ? raw : host ? `https://${host}/${raw.replace(/^@/, '')}` : null;
        return href ? [{ label, href }] : [];
    });
});
const showAbout = computed(() => a.value && (a.value.styles.length || a.value.uniqueOfferings || a.value.wontDo || a.value.languages));

// Gallery: 12 a page with "Load more" and a full-screen viewer.
const works = ref([]);
const worksMeta = ref(null);
const worksLoading = ref(true);
const worksMore = ref(false);
async function loadWorks(page = 1) {
    if (page > 1) worksMore.value = true;
    try {
        const res = await api.get(`/customer/artists/${a.value.id}/artworks`, { page, pageSize: 12 });
        works.value = page === 1 ? res.data : [...works.value, ...res.data];
        worksMeta.value = res.meta;
    } finally {
        worksLoading.value = false;
        worksMore.value = false;
    }
}
watch(() => a.value?.id, (id) => id && loadWorks(1), { immediate: true });
const open = ref(null);
const current = computed(() => (open.value != null ? works.value[open.value] : null));
function onKey(e) {
    if (open.value == null) return;
    if (e.key === 'Escape') open.value = null;
    else if (e.key === 'ArrowLeft' && open.value > 0) open.value -= 1;
    else if (e.key === 'ArrowRight' && open.value < works.value.length - 1) open.value += 1;
}
watch(open, (v) => {
    document.body.style.overflow = v != null ? 'hidden' : '';
    window[v != null ? 'addEventListener' : 'removeEventListener']('keydown', onKey);
});
onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKey);
});
</script>

<template>
    <PageSkeleton v-if="r.loading.value && !a" />
    <div v-else-if="!a" class="card">
        <EmptyState :title="r.error.value?.status === 404 ? 'Artist not found' : 'Couldn\'t load this artist'" body="They may no longer be taking bookings.">
            <template #action><Button variant="outline" to="/account/artists">Browse artists</Button></template>
        </EmptyState>
    </div>
    <div v-else class="pb-20 lg:pb-0">
        <RouterLink to="/account/artists" class="mb-3 inline-flex animate-page items-center gap-1 text-[13px] font-medium text-muted-foreground transition-colors hover:text-foreground">
            <ArrowLeft class="size-3.5" /> Find an artist
        </RouterLink>
        <div class="card animate-page overflow-hidden">
            <ProfileBanner :banner="a.bannerUrl" :cover="a.coverUrl" :collage="a.collage" class="h-32 w-full sm:h-44 lg:h-48" />
            <div class="flex flex-col gap-4 px-5 pb-5 sm:flex-row sm:items-end">
                <UserAvatar :name="a.name" :src="a.avatarUrl" class="-mt-9 size-[72px] text-lg ring-4 ring-card sm:-mt-12 sm:size-24 sm:text-xl" />
                <div class="min-w-0 flex-1">
                    <h1 class="flex items-center gap-1.5 text-2xl font-semibold tracking-tight">
                        {{ a.name }}
                        <BadgeCheck v-if="a.certified" class="size-5 text-primary" aria-label="Certified professional" />
                    </h1>
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                        <span v-if="a.shopName" class="inline-flex items-center gap-1"><Store class="size-3.5" /> {{ a.shopName }}</span>
                        <span v-if="a.city || a.state" class="inline-flex items-center gap-1"><MapPin class="size-3.5" /> {{ [a.city, a.state].filter(Boolean).join(', ') }}</span>
                        <span v-if="a.hourlyRate" class="tabular">From {{ money(a.hourlyRate) }}/hr</span>
                        <span v-if="a.yearsInTrade">{{ a.yearsInTrade }} years in trade</span>
                    </p>
                    <div v-if="!a.badgesHidden" class="mt-2 flex flex-wrap gap-1.5">
                        <Badge tone="success"><BadgeCheck class="size-3" /> Tattoo Verified</Badge>
                        <Badge tone="success"><ShieldCheck class="size-3" /> Digital Consent Compliant</Badge>
                        <Badge v-if="a.bbpCompliant" tone="info">BBP Compliant</Badge>
                        <Badge v-if="a.licensed" tone="info">Licensed</Badge>
                        <Badge v-if="a.topRated" tone="accent"><Star class="size-3" /> Top Rated</Badge>
                    </div>
                </div>
                <div class="hidden gap-2 sm:flex">
                    <img v-if="a.shopLogoUrl" :src="a.shopLogoUrl" :alt="`${a.shopName ?? a.name} logo`" class="size-10 rounded-lg border bg-card object-contain p-0.5" />
                    <Button size="lg" :to="quoteHref"><MessageSquareQuote /> Request a quote</Button>
                </div>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0 space-y-6">
                <Card v-if="showAbout">
                    <CardHeader title="About" />
                    <CardBody class="space-y-4 text-sm">
                        <div v-if="a.styles.length">
                            <p class="mb-1.5 text-xs font-medium text-muted-foreground">Specialties</p>
                            <div class="flex flex-wrap gap-1.5"><Badge v-for="s in a.styles" :key="s" tone="accent">{{ s }}</Badge></div>
                        </div>
                        <div v-for="[label, value] in [['Languages', a.languages], ['Unique offerings', a.uniqueOfferings], ['Won\'t do', a.wontDo]].filter(([, v]) => v)" :key="label">
                            <p class="text-xs font-medium text-muted-foreground">{{ label }}</p>
                            <p class="mt-0.5 whitespace-pre-line">{{ value }}</p>
                        </div>
                    </CardBody>
                </Card>

                <Card v-if="a.latestWork.length">
                    <div class="border-b px-5 py-4"><h2 class="inline-flex items-center gap-2 text-[15px] font-semibold"><Images class="size-4 text-accent" /> My latest work</h2></div>
                    <CardBody>
                        <div class="scrollbar-none -mx-1 flex snap-x gap-3 overflow-x-auto px-1 pb-1">
                            <template v-for="(c, i) in a.latestWork" :key="c.id">
                                <figure v-if="c.url" class="stagger w-56 shrink-0 snap-start overflow-hidden rounded-xl border bg-muted" :style="{ '--i': i }">
                                    <a :href="c.url" target="_blank" rel="noopener" class="block aspect-square"><img :src="c.url" :alt="c.description ?? 'Latest work'" loading="lazy" class="size-full object-cover" /></a>
                                    <figcaption v-if="c.description" class="line-clamp-2 bg-card px-3 py-2 text-xs text-muted-foreground">{{ c.description }}</figcaption>
                                </figure>
                            </template>
                        </div>
                    </CardBody>
                </Card>

                <Card v-if="a.virtualTour || a.introVideo">
                    <CardHeader title="Studio tour & intro" />
                    <CardBody class="space-y-4">
                        <div v-if="a.introVideo">
                            <p class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-muted-foreground"><Video class="size-3.5" /> Meet {{ a.name }}</p>
                            <video v-if="a.introVideo.kind === 'file'" :src="a.introVideo.url" controls preload="metadata" class="aspect-video w-full rounded-xl border bg-black" />
                            <iframe v-else-if="a.introVideo.kind === 'embed'" :src="a.introVideo.url" :title="`${a.name} introduction video`" class="aspect-video w-full rounded-xl border" allow="encrypted-media; picture-in-picture; fullscreen" sandbox="allow-scripts allow-same-origin allow-presentation" referrerpolicy="strict-origin-when-cross-origin" loading="lazy" />
                            <a v-else :href="a.introVideo.url" target="_blank" rel="noreferrer" class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline">Watch the introduction video <ExternalLink class="size-3.5" /></a>
                        </div>
                        <div v-if="a.virtualTour">
                            <p class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-muted-foreground"><Rotate3d class="size-3.5" /> 360° virtual tour</p>
                            <iframe v-if="a.virtualTour.embed" :src="a.virtualTour.url" :title="`${a.name} 360° studio tour`" class="aspect-video w-full rounded-xl border" allow="xr-spatial-tracking; fullscreen" sandbox="allow-scripts allow-same-origin allow-popups" referrerpolicy="strict-origin-when-cross-origin" loading="lazy" />
                            <a v-else :href="a.virtualTour.url" target="_blank" rel="noreferrer" class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline">Open the virtual tour <ExternalLink class="size-3.5" /></a>
                        </div>
                    </CardBody>
                </Card>

                <Card id="gallery" class="scroll-mt-20">
                    <CardHeader title="Gallery" :description="a.artworkCount ? `${a.artworkCount} piece${a.artworkCount === 1 ? '' : 's'}` : null" />
                    <CardBody>
                        <div v-if="worksLoading" class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <Skeleton v-for="i in 6" :key="i" class="aspect-square rounded-lg" />
                        </div>
                        <EmptyState v-else-if="!works.length" :icon="ImageOff" title="No public work yet" body="This artist hasn't shared their portfolio here yet." class="py-8" />
                        <template v-else>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                <button v-for="(w, i) in works" :key="w.id" type="button" class="stagger group relative aspect-square overflow-hidden rounded-lg bg-muted" :style="{ '--i': i % 12 }" @click="open = i">
                                    <img v-if="w.imageUrl" :src="w.imageUrl" :alt="w.title" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105" />
                                    <span class="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-2 pb-1.5 pt-6 text-left text-xs font-medium text-white opacity-0 transition-opacity group-hover:opacity-100">{{ w.title }}</span>
                                </button>
                            </div>
                            <div v-if="worksMeta && worksMeta.page < worksMeta.pageCount" class="mt-4 text-center">
                                <Button variant="outline" size="sm" :loading="worksMore" loading-text="Loading" @click="loadWorks(worksMeta.page + 1)">Load more</Button>
                            </div>
                        </template>
                    </CardBody>
                </Card>
            </div>

            <div class="space-y-6">
                <Card v-if="a.travel.length">
                    <div class="border-b px-5 py-4"><h2 class="inline-flex items-center gap-2 text-[15px] font-semibold"><Plane class="size-4 text-accent" /> Travel &amp; guest spots</h2></div>
                    <ul class="divide-y">
                        <li v-for="t in a.travel" :key="t.id" class="space-y-1 px-5 py-3 text-sm">
                            <div class="flex items-center gap-2">
                                <p class="font-medium">{{ t.destinationName }}</p>
                                <Badge v-if="t.isConvention" tone="accent">Convention</Badge>
                            </div>
                            <p class="text-xs text-muted-foreground">{{ t.city }}, {{ t.state }} · {{ fmtDate(t.startDate).replace(/, \d{4}$/, '') }} – {{ fmtDate(t.endDate) }}</p>
                            <div class="flex gap-3 pt-1">
                                <a :href="t.mapUrl" target="_blank" rel="noreferrer" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"><MapPin class="size-3" /> Map</a>
                                <RouterLink :to="quoteHref" class="text-xs font-medium text-primary hover:underline">Book there →</RouterLink>
                            </div>
                        </li>
                    </ul>
                </Card>

                <Card>
                    <div class="border-b px-5 py-4">
                        <h2 class="inline-flex items-center gap-2 text-[15px] font-semibold"><Clock class="size-4 text-muted-foreground" /> Business hours</h2>
                        <p class="text-[13px] text-muted-foreground">Studio time (Pacific)</p>
                    </div>
                    <CardBody class="py-3">
                        <ul class="text-sm">
                            <li v-for="(h, i) in a.hours" :key="h.day" :class="cn('flex justify-between py-1.5 capitalize', i === todayIdx && 'font-semibold')">
                                <span>{{ h.day }}<span v-if="i === todayIdx" class="ml-1.5 text-xs font-medium normal-case text-primary">Today</span></span>
                                <span :class="cn('tabular', h.closed && 'text-muted-foreground')">{{ h.closed ? 'Closed' : `${hhmm(h.from)} – ${hhmm(h.to)}` }}</span>
                            </li>
                        </ul>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader title="Shop" />
                    <CardBody class="space-y-3 text-sm">
                        <p v-if="a.address" class="flex gap-2">
                            <MapPin class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                            <span>
                                {{ a.address }}
                                <a v-if="a.mapUrl" :href="a.mapUrl" target="_blank" rel="noreferrer" class="ml-1.5 inline-flex items-center gap-0.5 text-xs font-medium text-primary hover:underline">Directions <ExternalLink class="size-3" /></a>
                            </span>
                        </p>
                        <a v-if="a.contact?.phone" :href="`tel:${a.contact.phone.replace(/[^\d+]/g, '')}`" class="flex items-center gap-2 break-all hover:text-primary"><Phone class="size-4 shrink-0 text-muted-foreground" /> {{ phoneLabel(a.contact.phone) }}</a>
                        <a v-if="a.contact?.email" :href="`mailto:${a.contact.email}`" class="flex items-center gap-2 break-all hover:text-primary"><Mail class="size-4 shrink-0 text-muted-foreground" /> {{ a.contact.email }}</a>
                        <a v-if="a.contact?.website" :href="a.contact.website.startsWith('http') ? a.contact.website : `https://${a.contact.website}`" target="_blank" rel="noreferrer" class="flex items-center gap-2 break-all hover:text-primary"><Globe class="size-4 shrink-0 text-muted-foreground" /> {{ a.contact.website.replace(/^https?:\/\//, '') }}</a>
                        <a v-if="a.contact?.instagram" :href="instaUrl(a.contact.instagram)" target="_blank" rel="noreferrer" class="flex items-center gap-2 break-all hover:text-primary"><Globe class="size-4 shrink-0 text-muted-foreground" /> Instagram · {{ a.contact.instagram.replace(/^https?:\/\/(www\.)?instagram\.com\//, '@') }}</a>
                        <div v-if="socials.length" class="flex flex-wrap gap-1.5 pt-1">
                            <a v-for="l in socials" :key="l.label" :href="l.href" target="_blank" rel="noreferrer" class="inline-flex h-7 items-center gap-1 rounded-full border px-2.5 text-xs font-medium transition-colors hover:border-primary/40 hover:text-primary">{{ l.label }} <ExternalLink class="size-3" /></a>
                        </div>
                        <p v-if="a.depositAmount > 0" class="rounded-lg bg-muted/60 px-3 py-2 text-xs text-muted-foreground">Typical deposit: <span class="tabular font-semibold text-foreground">{{ money(a.depositAmount) }}</span>, deducted from your price.</p>
                        <div v-if="a.paymentMethods.length">
                            <p class="mb-1.5 text-xs font-medium text-muted-foreground">Accepts</p>
                            <div class="flex flex-wrap gap-1.5"><Badge v-for="m in a.paymentMethods" :key="m">{{ m }}</Badge></div>
                        </div>
                    </CardBody>
                </Card>

                <Card v-if="a.amenities.length">
                    <CardHeader title="Amenities" />
                    <CardBody class="grid grid-cols-2 gap-x-3 gap-y-2 text-[13px]">
                        <span v-for="m in a.amenities" :key="m" class="flex items-center gap-1.5"><Check class="size-3.5 shrink-0 text-success" /> {{ m }}</span>
                    </CardBody>
                </Card>
            </div>
        </div>

        <div class="fixed inset-x-0 bottom-[calc(3.9rem+env(safe-area-inset-bottom))] z-30 border-t bg-background/90 px-4 py-3 backdrop-blur-xl sm:hidden">
            <Button size="lg" class="w-full" :to="quoteHref"><MessageSquareQuote /> Request a quote</Button>
        </div>

        <Teleport to="body">
            <div v-if="current" class="fixed inset-0 z-[80] flex animate-fade-in flex-col bg-black/90 p-4" role="dialog" aria-modal="true" :aria-label="current.title" @click="open = null">
                <div class="flex justify-end">
                    <button type="button" class="grid size-10 place-items-center rounded-full text-white/80 hover:bg-white/10" aria-label="Close"><X /></button>
                </div>
                <div class="relative flex flex-1 items-center justify-center" @click.stop>
                    <button v-if="open > 0" type="button" class="absolute left-0 z-10 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Previous" @click="open -= 1"><ChevronLeft /></button>
                    <img :src="current.imageUrl ?? ''" :alt="current.title" class="h-[min(68dvh,880px)] w-auto max-w-[min(84vw,1100px)] object-contain" />
                    <button v-if="open < works.length - 1" type="button" class="absolute right-0 z-10 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Next" @click="open += 1"><ChevronRight /></button>
                </div>
                <div class="pt-3 text-center text-white" @click.stop>
                    <p class="font-medium">{{ current.title }}</p>
                    <p class="text-xs text-white/60">{{ [current.style, current.subject, current.placement].filter(Boolean).join(' · ') }}</p>
                </div>
            </div>
        </Teleport>
    </div>
</template>
