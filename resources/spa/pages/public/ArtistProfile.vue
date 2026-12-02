<script setup>
import { computed, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import {
    Accessibility, ArrowLeft, Award, Ban, Banknote, Bike, CalendarDays, CircleParking, Coffee, CreditCard, Drama, Droplet, ExternalLink, FileCheck2,
    Footprints, Gem, Globe, HeartHandshake, Languages, Mail, MapPin, MapPinned, Phone, Plane, Rotate3d, Snowflake, Sparkles, Star, Syringe, TriangleAlert, Video, Wifi,
} from 'lucide-vue-next';
import { api } from '@/lib/api';
import { cn } from '@/lib/utils';
import { formatPhone } from '@/lib/customer/constants';
import { bookHref, fmtDay, initials, quoteHref } from '@/lib/public/artists';
import { useArtist } from '@/lib/public/useArtist';
import { useRequest } from '@/composables/useRequest';
import WpHero from '@/components/site/WpHero.vue';
import ChromeIcon from '@/components/site/ChromeIcon.vue';
import ArtworkThumb from '@/components/public/ArtworkThumb.vue';
import ArtistMissing from '@/components/public/ArtistMissing.vue';
import Lightbox from '@/components/ui/Lightbox.vue';

/**
 * /a/{slug} (old /artist-details/{username}): public artist profile in the tattoome.net "Tattoome Artist" design
 * (tattoome-next components/site/artists/artist-showcase.tsx): banner, photo card with the TattooMe badges,
 * details, gallery (latest 10), amenities, map and working hours. Always dark.
 */
const props = defineProps({ username: { type: String, required: true } });
const router = useRouter();
const meta = (a) => {
    const place = [a.city, a.state].filter(Boolean).join(', ');
    return {
        title: `${a.name}${a.shopName ? ` · ${a.shopName}` : ''}${place ? `, ${place}` : ''}`,
        description: [`${a.name} is a tattoo artist${a.shopName ? ` at ${a.shopName}` : ''}${place ? ` in ${place}` : ''} on TattooMe.`, a.styles.length ? `Styles: ${a.styles.slice(0, 5).join(', ')}.` : '', 'View the portfolio, studio hours and travel dates, and request a quote.'].filter(Boolean).join(' '),
    };
};
const r = useArtist(() => props.username, { meta });
const a = computed(() => r.data.value);

const ASSETS = '/spa/brand/artist-profile';
const DEFAULT_BANNER = `${ASSETS}/artist-banner.webp`;
const BADGES = [
    { key: 'verified', img: 'badge-verified', title: 'TattooMe Verified', text: 'Identity & documents verified by TattooMe.' },
    { key: 'bbpCompliant', img: 'badge-bbp', title: 'BBP Compliant', text: 'Bloodborne Pathogen certification is current and verified.' },
    { key: 'licensed', img: 'badge-licensed', title: 'Licensed Artist', text: 'State license verified and in good standing.' },
    { key: 'topRated', img: 'badge-top-rated', title: 'Top Rated', text: 'Highly rated by clients for quality and professionalism.' },
    { key: 'consentCompliant', img: 'badge-digital-consent', title: 'Digital Consent Compliant', text: 'Uses the TattooMe digital consent system.' },
];
const AMENITY_ICON = {
    'Walk-ins welcome': Footprints, 'Free consultation': HeartHandshake, 'Certified professionals': Award, Parking: CircleParking, 'Bike parking': Bike,
    'Wheelchair accessible': Accessibility, 'Air conditioned': Snowflake, 'Free Wi-Fi': Wifi, Water: Droplet, Coffee: Coffee, 'Masks worn': Drama, 'Vaccinated staff': Syringe,
};
const PAYMENT = {
    Cash: { label: 'Cash', tone: 'text-emerald-600', icon: Banknote },
    Check: { label: 'Check', tone: 'text-slate-700', icon: FileCheck2 },
    CC: { label: 'Credit / debit card', tone: 'text-sky-700', icon: CreditCard },
    Venmo: { label: 'Venmo', tone: 'text-[#008CFF]', glyph: 'V' },
    Zelle: { label: 'Zelle', tone: 'text-[#6D1ED4]', glyph: 'Z' },
    CashApp: { label: 'Cash App', tone: 'text-[#00C244]', glyph: '$' },
    Paypal: { label: 'PayPal', tone: 'text-[#003087]', glyph: 'P', italic: true },
    ApplePay: { label: 'Apple Pay', tone: 'text-black', glyph: ' Pay', small: true },
    GooglePay: { label: 'Google Pay', tone: 'text-[#4285F4]', glyph: 'G Pay', small: true },
};
const pay = (m) => PAYMENT[m] ?? { label: m, tone: 'text-black', glyph: m.slice(0, 2), small: true };
const DAY_LABEL = { monday: 'Monday', tuesday: 'Tuesday', wednesday: 'Wednesday', thursday: 'Thursday', friday: 'Friday', saturday: 'Saturday', sunday: 'Sunday' };
const clock = (v) => {
    if (!v) return '';
    const [h = 0, m = 0] = v.split(':').map(Number);
    return `${String(h % 12 || 12).padStart(2, '0')}:${String(m).padStart(2, '0')}${h < 12 ? 'AM' : 'PM'}`;
};
const today = (new Date().getDay() + 6) % 7;
const list = (v) => String(v ?? '').split(',').map((s) => s.trim()).filter(Boolean);
/** Only http(s) links from artist-entered data; a bare handle / domain is completed for its platform. */
function link(value, base) {
    const v = value?.replace(/\s+/g, '');
    if (!v) return null;
    if (/^https?:\/\//i.test(v)) return v;
    if (/^[a-z][a-z0-9+.-]*:/i.test(v)) return null;
    if (/^[^\s@/]+\.[a-z]{2,}(\/\S*)?$/i.test(v)) return `https://${v}`;
    return base ? `${base}${encodeURIComponent(v.replace(/^@/, ''))}` : null;
}
const phoneHref = (p) => `tel:+1${String(p).replace(/\D/g, '').replace(/^1(?=\d{10}$)/, '')}`;

const bannerFailed = ref(false);
const logoFailed = ref(false);
const photoFailed = ref(false);
const banner = computed(() => (bannerFailed.value ? null : a.value?.bannerUrl ?? a.value?.coverUrl ?? null));
const logo = computed(() => (logoFailed.value ? null : a.value?.shopLogoUrl));
const earned = computed(() => (a.value && !a.value.badgesHidden ? BADGES.filter((b) => a.value[b.key] === true) : []));
const c = computed(() => a.value?.contact);
const socials = computed(() =>
    c.value
        ? [
              { key: 'facebook', label: 'Facebook', href: link(c.value.facebook, 'https://facebook.com/'), tone: 'bg-[#1877F2]' },
              { key: 'instagram', label: 'Instagram', href: link(c.value.instagram, 'https://instagram.com/'), tone: 'bg-[radial-gradient(circle_at_30%_110%,#fdf497_0%,#fd5949_45%,#d6249f_60%,#285AEB_90%)]' },
              { key: 'youtube', label: 'YouTube', href: link(c.value.youtube), tone: 'bg-[#FF0000]' },
              { key: 'twitter', label: 'X', href: link(c.value.twitter, 'https://x.com/'), tone: 'bg-black ring-1 ring-white/30' },
              { key: 'yelp', label: 'Yelp', href: link(c.value.yelp), tone: 'bg-[#D32323]' },
              { key: 'map', label: 'Google Maps', href: link(c.value.googleMap) ?? a.value.mapUrl, tone: 'bg-[linear-gradient(135deg,#34A853,#4285F4_50%,#FBBC05)]' },
          ].filter((s) => s.href)
        : [],
);
const website = computed(() => link(c.value?.website));
const place = computed(() => [a.value?.city, a.value?.state].filter(Boolean).join(', '));
const rows = computed(() =>
    a.value
        ? [
              { key: 'styles', icon: Gem, title: 'Specialty', items: a.value.styles, chip: Sparkles },
              { key: 'languages', icon: Globe, title: 'Language Spoken', items: list(a.value.languages), chip: Languages },
              { key: 'offerings', icon: Sparkles, title: 'Unique Offerings', items: list(a.value.uniqueOfferings), chip: Star },
              { key: 'wontDo', icon: TriangleAlert, title: "Won't Do", items: list(a.value.wontDo), chip: Ban, danger: true },
          ].filter((x) => x.items.length)
        : [],
);
const hasMedia = computed(() => !!(a.value?.introVideo || a.value?.tour360?.length || a.value?.virtualTour));

// Gallery: just the latest few here; the rest is on /a/{slug}/work.
const LATEST = 10;
const gallery = useRequest(() => (a.value ? api.get(`/public/artists/${encodeURIComponent(a.value.username)}/artworks`, { page: 1, pageSize: LATEST }) : Promise.resolve(null)), { deps: () => a.value?.username });
const works = computed(() => gallery.data.value?.data ?? []);
const zoom = ref(null);

/** "Back": to the previous page when the visitor came from this site, otherwise to the artist directory. */
function back(e) {
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
    if (window.history.state?.back) {
        e.preventDefault();
        router.back();
    }
}
const TRAVEL_BANNER = '/spa/site/wp-content/uploads/2026/06/TravelingArtist.png';
const dateTile = (v) => {
    const d = new Date(`${String(v).slice(0, 10)}T12:00:00`);
    return Number.isNaN(d.getTime()) ? null : { month: d.toLocaleDateString('en-US', { month: 'short' }), day: d.getDate() };
};
</script>

<template>
    <div class="dark bg-black [color-scheme:dark]">
        <WpHero compact />
        <div v-if="r.loading.value && !a" aria-busy="true" aria-label="Loading artist">
            <img :src="DEFAULT_BANNER" alt="" aria-hidden="true" class="h-[120px] w-full object-cover sm:h-[180px] lg:h-[240px]" />
            <div class="mx-auto grid max-w-[1180px] gap-8 px-4 py-10 sm:px-6 sm:py-14 lg:grid-cols-2 lg:gap-10 lg:py-[70px]">
                <div class="aspect-[8/7] animate-pulse rounded-[28px] bg-white/10" />
                <div class="space-y-4">
                    <div class="h-8 w-64 max-w-full animate-pulse rounded bg-white/10" />
                    <div class="h-10 w-40 animate-pulse rounded bg-white/10" />
                    <div v-for="i in 4" :key="i" class="h-12 w-full animate-pulse rounded bg-white/10" />
                </div>
            </div>
        </div>
        <div v-else-if="!a" class="bg-background [color-scheme:light] dark:[color-scheme:dark]">
            <ArtistMissing :gone="r.gone.value" @retry="r.reload()" />
        </div>
        <div v-else class="tm-artist-page overflow-x-clip bg-black font-[family-name:var(--cf-slab)] text-white">
            <!-- Banner: the artist's own banner, otherwise the TattooMe Artist banner. -->
            <div class="relative h-[120px] overflow-hidden bg-[#111] sm:h-[180px] lg:h-[240px]">
                <img v-if="banner" :src="banner" :alt="`${a.name} banner`" class="size-full object-cover object-center" @error="bannerFailed = true" />
                <img v-else :src="DEFAULT_BANNER" alt="TattooMe Artist" class="size-full object-cover object-center" />
            </div>

            <div class="mx-auto max-w-[1180px] px-4 sm:px-6">
                <RouterLink to="/artist-profile" class="mt-6 inline-flex items-center gap-2 rounded-md border border-white/25 px-4 py-2 text-[15px] font-medium transition-colors hover:border-white/60 hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-white sm:mt-8" @click="back">
                    <ArrowLeft class="size-4" /> Back
                </RouterLink>

                <section class="grid gap-8 pt-6 pb-10 sm:pt-8 sm:pb-14 lg:grid-cols-2 lg:gap-10 lg:pt-10 lg:pb-[70px]">
                    <div>
                        <div class="overflow-hidden rounded-[28px] border border-white/10 bg-[#1b1b1b]">
                            <div class="relative aspect-[8/7] bg-[#232323]">
                                <img v-if="a.avatarUrl && !photoFailed" :src="a.avatarUrl" :alt="a.name" class="size-full object-cover" @error="photoFailed = true" />
                                <div v-else class="grid size-full place-items-center bg-[radial-gradient(circle_at_50%_35%,#333,#1b1b1b_70%)]">
                                    <span role="img" :aria-label="a.name" class="grid aspect-square w-[46%] max-w-56 place-items-center rounded-full border border-white/15 bg-[#2e2e2e] text-[clamp(3rem,9vw,5.5rem)] leading-none font-semibold tracking-wide text-white/90 shadow-[inset_0_2px_12px_rgba(0,0,0,.5)]">
                                        {{ initials(a.name) || '?' }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 px-5 py-4">
                                <p class="min-w-0 truncate text-lg">{{ a.shopName ?? place ?? a.name }}</p>
                                <div v-if="socials.length" class="flex shrink-0 items-center gap-1.5">
                                    <a v-for="s in socials" :key="s.key" :href="s.href" target="_blank" rel="noopener noreferrer" :aria-label="s.label" :class="cn('grid size-6 place-items-center rounded-full text-white transition-transform hover:scale-110', s.tone)">
                                        <svg v-if="s.key === 'facebook'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="size-3.5"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2.4H8v3h2.6V21h2.9Z" /></svg>
                                        <svg v-else-if="s.key === 'instagram'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-3.5"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="0.6" fill="currentColor" /></svg>
                                        <ChromeIcon v-else-if="s.key === 'youtube'" name="youtube" class="size-3.5" />
                                        <span v-else-if="s.key === 'twitter'" class="font-sans text-[11px] font-bold">𝕏</span>
                                        <Star v-else-if="s.key === 'yelp'" class="size-3.5 fill-current" />
                                        <MapPinned v-else class="size-3.5" />
                                    </a>
                                </div>
                            </div>
                        </div>
                        <ul v-if="earned.length" aria-label="TattooMe badges" class="mt-5 flex flex-wrap gap-3">
                            <li v-for="b in earned" :key="b.key" class="group relative">
                                <span tabindex="0" class="block rounded-xl border border-white/15 bg-[#1f1f1f] p-1.5 outline-none transition-colors hover:border-white/40 focus-visible:border-white/60">
                                    <img :src="`${ASSETS}/${b.img}.webp`" :alt="b.title" class="size-12 sm:size-14" />
                                </span>
                                <span role="tooltip" class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 w-52 -translate-x-1/2 rounded-lg border border-white/15 bg-[#111] px-3 py-2 text-center text-xs leading-snug opacity-0 shadow-xl group-focus-within:opacity-100 group-hover:opacity-100 group-hover:transition-opacity">
                                    <b class="block text-[13px]">{{ b.title }}</b>
                                    <span class="text-white/70">{{ b.text }}</span>
                                </span>
                            </li>
                        </ul>
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <h1 class="flex items-center gap-2 text-[28px] leading-tight font-semibold sm:text-[32px]">
                                {{ a.name }}
                                <span v-if="a.verified && !a.badgesHidden" title="TattooMe Verified" class="grid size-6 place-items-center rounded-full bg-white/90 text-black">
                                    <svg viewBox="0 0 24 24" class="size-4" aria-label="TattooMe Verified"><path fill="currentColor" d="m9.6 16.6-4.2-4.2 1.4-1.4 2.8 2.8 7.6-7.6 1.4 1.4z" /></svg>
                                </span>
                            </h1>
                            <span v-if="a.yearsInTrade" class="text-[15px] text-white/85">({{ a.yearsInTrade }} {{ a.yearsInTrade === 1 ? 'Year' : 'Years' }} In Trade)</span>
                        </div>
                        <p v-if="place" class="mt-1 flex items-center gap-1.5 text-sm text-white/60"><MapPin class="size-3.5" /> {{ place }}</p>
                        <p v-if="a.hourlyRate" class="mt-4 flex items-baseline gap-2">
                            <span class="font-sans text-[40px] leading-none font-bold">${{ Number(a.hourlyRate).toLocaleString('en-US', { maximumFractionDigits: 2 }) }}</span>
                            <span class="text-lg font-medium">Per Hour</span>
                        </p>

                        <div class="mt-6 border-b border-dashed border-white/25">
                            <div v-for="row in rows" :key="row.key" class="flex gap-4 border-t border-dashed border-white/25 py-3.5">
                                <span aria-hidden="true" :class="cn('mt-1 grid size-8 shrink-0 rotate-45 place-items-center rounded-md border', row.danger ? 'border-red-500/70' : 'border-white/50')">
                                    <component :is="row.icon" :class="cn('size-3.5 -rotate-45', row.danger && 'text-red-500')" />
                                </span>
                                <div class="min-w-0">
                                    <p :class="cn('text-[15px]', row.danger && 'text-red-500')">{{ row.title }}</p>
                                    <ul class="mt-1.5 flex flex-wrap gap-1.5">
                                        <li v-for="t in row.items" :key="t" :class="cn('inline-flex items-center gap-1 rounded border px-1.5 py-0.5 text-[11px]', row.danger ? 'border-white/25 text-white/85 [&>svg]:text-red-500' : 'border-white/30 text-white/85')">
                                            <component :is="row.chip" class="size-2.5" />{{ t }}
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div v-if="c?.phone || c?.email || website || logo" class="mt-5 flex flex-wrap gap-2.5">
                            <a v-if="c?.phone" :href="phoneHref(c.phone)" :aria-label="`Call ${formatPhone(c.phone)}`" class="grid size-[52px] place-items-center rounded-xl border border-white/30 bg-black transition-colors hover:border-white/70 hover:bg-white/5"><Phone class="size-5" /></a>
                            <a v-if="c?.email" :href="`mailto:${c.email}`" :aria-label="`Email ${c.email}`" class="grid size-[52px] place-items-center rounded-xl border border-white/30 bg-black transition-colors hover:border-white/70 hover:bg-white/5"><Mail class="size-5" /></a>
                            <a v-if="website" :href="website" target="_blank" rel="noopener noreferrer" aria-label="Website" class="grid size-[52px] place-items-center rounded-xl border border-white/30 bg-black transition-colors hover:border-white/70 hover:bg-white/5"><Globe class="size-5" /></a>
                            <component :is="website ? 'a' : 'span'" v-if="logo" v-bind="website ? { href: website, target: '_blank', rel: 'noopener noreferrer' } : {}" :title="`${a.shopName ?? a.name} logo`" class="grid size-[52px] place-items-center rounded-xl border border-white/30 bg-black p-1 transition-colors hover:border-white/70 hover:bg-white/5">
                                <img :src="logo" :alt="`${a.shopName ?? a.name} logo`" class="size-full rounded-[10px] object-cover" @error="logoFailed = true" />
                            </component>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-3">
                            <RouterLink :to="bookHref(a.ref)" class="rounded-md bg-[#3a3a3a] px-6 py-3 text-[15px] font-semibold transition-colors hover:bg-[#4a4a4a] focus-visible:outline-2 focus-visible:outline-white">Book Now</RouterLink>
                            <RouterLink :to="quoteHref(a.ref)" class="rounded-md bg-[#3a3a3a] px-6 py-3 text-[15px] font-semibold transition-colors hover:bg-[#4a4a4a] focus-visible:outline-2 focus-visible:outline-white">Get a Quote</RouterLink>
                        </div>

                        <div v-if="a.paymentMethods.length" class="mt-5 flex flex-wrap items-center gap-2.5">
                            <span class="mr-1 text-[15px]">Payments Accepted</span>
                            <span v-for="m in a.paymentMethods" :key="m" :title="pay(m).label" :aria-label="pay(m).label" :class="cn('grid h-8 min-w-8 place-items-center rounded-md bg-white px-1', pay(m).tone)">
                                <component :is="pay(m).icon" v-if="pay(m).icon" class="size-4" />
                                <b v-else :class="cn('font-sans leading-none', pay(m).small ? 'text-[11px]' : 'text-[15px]', pay(m).italic && 'italic')">{{ pay(m).glyph }}</b>
                            </span>
                        </div>
                        <p v-if="a.depositAmount > 0" class="mt-3 text-sm text-white/60">Typical deposit ${{ a.depositAmount.toFixed(2) }}, deducted from your final price.</p>
                    </div>
                </section>

                <!-- Intro video and studio tour (only when the artist has them). -->
                <section v-if="hasMedia" class="pb-14 lg:pb-[70px]">
                    <h2 class="mb-8 text-center text-[32px] font-semibold sm:text-[36px]">Meet the Artist</h2>
                    <div :class="cn('grid gap-6', a.introVideo && a.virtualTour && 'lg:grid-cols-2')">
                        <figure v-if="a.introVideo">
                            <figcaption class="mb-2 flex items-center gap-1.5 text-sm text-white/70"><Video class="size-4" /> Meet {{ a.name }}</figcaption>
                            <video v-if="a.introVideo.kind === 'file'" :src="a.introVideo.url" controls preload="metadata" class="aspect-video w-full rounded-2xl border border-white/10 bg-black" />
                            <iframe v-else :src="a.introVideo.url" :title="`${a.name} introduction video`" class="aspect-video w-full rounded-2xl border border-white/10" allow="encrypted-media; picture-in-picture; fullscreen" sandbox="allow-scripts allow-same-origin allow-presentation" referrerpolicy="strict-origin-when-cross-origin" loading="lazy" />
                        </figure>
                        <figure v-if="a.virtualTour">
                            <figcaption class="mb-2 flex items-center gap-1.5 text-sm text-white/70"><Rotate3d class="size-4" /> 360° virtual tour</figcaption>
                            <iframe v-if="a.virtualTour.embed" :src="a.virtualTour.url" :title="`${a.name} 360° studio tour`" class="aspect-video w-full rounded-2xl border border-white/10" allow="xr-spatial-tracking; fullscreen" sandbox="allow-scripts allow-same-origin allow-popups" referrerpolicy="strict-origin-when-cross-origin" loading="lazy" />
                            <a v-else :href="a.virtualTour.url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 underline">Open the virtual tour <ExternalLink class="size-3.5" /></a>
                        </figure>
                    </div>
                </section>

                <section v-if="a.travel.length" class="pb-14 lg:pb-[70px]">
                    <div class="grid overflow-hidden rounded-[28px] border border-white/15 bg-[#141414] lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                        <div class="relative h-[210px] bg-white sm:h-[280px] lg:h-auto lg:min-h-[420px]">
                            <img :src="TRAVEL_BANNER" alt="" class="absolute inset-0 size-full object-contain p-2" />
                        </div>
                        <div class="flex flex-col justify-center px-5 py-7 sm:px-8 lg:py-10">
                            <p class="flex items-center gap-2 text-xs font-semibold tracking-[0.25em] text-[#d4ad5a] uppercase"><Plane class="size-4" /> On the road</p>
                            <h2 class="mt-2 text-[28px] leading-tight font-semibold sm:text-[34px]">Upcoming Travel</h2>
                            <p class="mt-1 text-sm text-white/60">Catch this artist near you.</p>
                            <ul class="mt-5 space-y-3">
                                <li v-for="t in a.travel" :key="t.id" class="flex gap-4 rounded-2xl border border-white/12 bg-black/40 p-4 transition-colors hover:border-[#d4ad5a]/60">
                                    <div v-if="t.startDate && dateTile(t.startDate)" class="flex size-16 shrink-0 flex-col items-center justify-center rounded-xl bg-[#d4ad5a] text-[#141414]" aria-hidden="true">
                                        <span class="text-[11px] font-bold tracking-widest uppercase">{{ dateTile(t.startDate).month }}</span>
                                        <span class="text-2xl leading-none font-bold">{{ dateTile(t.startDate).day }}</span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[18px] font-semibold break-words first-letter:uppercase">{{ t.destinationName }}</p>
                                        <p class="mt-1 flex items-center gap-1.5 text-sm text-white/75">
                                            <CalendarDays class="size-3.5 shrink-0" />{{ t.startDate ? fmtDay(t.startDate) : '' }}{{ t.endDate && t.endDate !== t.startDate ? ` – ${fmtDay(t.endDate)}` : '' }}
                                        </p>
                                        <a :href="t.mapUrl" target="_blank" rel="noopener noreferrer" class="mt-1 flex items-start gap-1.5 text-sm text-white/75 hover:text-white">
                                            <MapPin class="mt-0.5 size-3.5 shrink-0" /> {{ [t.city, t.state].filter(Boolean).join(', ') || t.address }}
                                        </a>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>
            </div>

            <section class="bg-[#1a1a1a] py-14 lg:py-[70px]">
                <div class="mx-auto max-w-[1180px] px-4 sm:px-6">
                    <h2 class="mb-8 text-center text-[32px] font-semibold sm:text-[36px]">Gallery</h2>
                    <div v-if="gallery.loading.value" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" aria-busy="true" aria-label="Loading gallery">
                        <div v-for="i in Math.min(Math.max(a.artworkCount, 3), LATEST)" :key="i" class="aspect-square animate-pulse rounded-2xl bg-white/5" />
                    </div>
                    <div v-else-if="!works.length" class="mx-auto max-w-sm text-center">
                        <div class="mx-auto mb-4 size-32 overflow-hidden rounded-2xl border border-white/10"><ArtworkThumb alt="No artwork yet" /></div>
                        <p class="text-white/70">{{ gallery.error.value ? "The gallery couldn't load. Please refresh to try again." : "This artist hasn't shared their portfolio here yet." }}</p>
                    </div>
                    <template v-else>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                            <button v-for="(w, i) in works" :key="w.id" type="button" :aria-label="`Open ${w.title}`" class="group aspect-square overflow-hidden rounded-2xl border border-white/10 focus-visible:outline-2 focus-visible:outline-white" @click="zoom = i">
                                <ArtworkThumb :src="w.imageUrl" :alt="w.title" img-class="transition-transform duration-500 group-hover:scale-105" />
                            </button>
                        </div>
                        <div class="mt-8 text-center">
                            <RouterLink :to="`/a/${encodeURIComponent(username)}/work`" class="inline-block rounded-md bg-[#3a3a3a] px-6 py-3 text-[15px] font-semibold hover:bg-[#4a4a4a]">
                                View all artwork{{ a.artworkCount > works.length ? ` (${a.artworkCount})` : '' }}
                            </RouterLink>
                        </div>
                        <Lightbox v-model:index="zoom" :images="works.map((w) => w.imageUrl)" alt="Artwork" />
                    </template>
                </div>
            </section>

            <section v-if="a.amenities.length" class="mx-auto max-w-[1180px] px-4 pt-10 sm:px-6 lg:pt-12">
                <h2 class="mb-4 text-center text-[22px] font-semibold sm:text-[26px]">Amenities</h2>
                <ul class="flex flex-wrap justify-center gap-2">
                    <li v-for="label in a.amenities" :key="label" class="flex w-[calc(33.333%-6px)] flex-col items-center justify-center gap-1.5 rounded-md border border-white/20 px-1.5 py-2.5 text-center text-[12px] leading-tight sm:w-auto sm:flex-row sm:gap-2 sm:px-3.5 sm:py-2 sm:text-[13px]">
                        <component :is="AMENITY_ICON[label] ?? Sparkles" class="size-5 shrink-0 sm:size-4" :stroke-width="1.5" />
                        {{ label }}
                    </li>
                </ul>
            </section>

            <section class="mx-auto grid max-w-[1180px] gap-6 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:py-[70px]">
                <div v-if="a.address" class="overflow-hidden rounded-[28px] border border-white/10 bg-[#111]">
                    <iframe :title="`Map: ${a.address}`" :src="`https://maps.google.com/maps?q=${encodeURIComponent(a.address)}&z=15&output=embed`" class="h-[340px] w-full lg:h-full lg:min-h-[480px]" loading="lazy" referrerpolicy="no-referrer-when-downgrade" />
                </div>
                <div :class="cn('rounded-[28px] border border-white/25 bg-black px-6 py-7 sm:px-8', !a.address && 'lg:col-span-2')">
                    <h2 class="text-[28px] leading-tight font-semibold sm:text-[34px]">Regular Working Hours</h2>
                    <p class="mt-1 text-sm text-white/55">Studio time (Pacific)</p>
                    <dl class="mt-4">
                        <div v-for="(h, i) in a.hours" :key="h.day" :class="cn('flex items-center justify-between gap-4 border-b border-white/15 py-4 last:border-b-0', i === today && '-mx-3 rounded-lg border-transparent bg-white/[.06] px-3')">
                            <dt class="text-[17px] font-semibold">
                                {{ DAY_LABEL[h.day] ?? h.day }}<span v-if="i === today" class="ml-2 text-xs font-normal text-white/60">Today</span>
                            </dt>
                            <dd :class="cn('font-sans text-[16px] font-semibold tabular-nums', h.closed && 'text-red-500')">{{ h.closed ? 'Closed' : `${clock(h.from)}-${clock(h.to)}` }}</dd>
                        </div>
                    </dl>
                    <a v-if="a.address && a.mapUrl" :href="a.mapUrl" target="_blank" rel="noopener noreferrer" class="mt-4 flex items-start gap-1.5 text-sm text-white/70 hover:text-white"><MapPin class="mt-0.5 size-4 shrink-0" /> {{ a.address }}</a>
                </div>
            </section>
        </div>
    </div>
</template>
