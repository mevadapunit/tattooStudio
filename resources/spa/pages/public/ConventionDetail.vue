<script setup>
import { computed, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ArrowLeft, CalendarDays, CalendarX2, Clock, Globe, Mail, MapPin, Navigation, Phone, Sparkles, Tag, Ticket, User } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { cn } from '@/lib/utils';
import { formatPhone } from '@/lib/customer/constants';
import { useRequest } from '@/composables/useRequest';
import SitePage from '@/components/public/SitePage.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * /convention/{id}/{slug} (tattoome-next app/(site)/(framed)/convention + components/site/forms/convention-detail.tsx):
 * hero, stats, about, gallery, details sidebar, contact, map. Approved conventions only; a stale slug is corrected.
 */
const props = defineProps({ id: { type: String, required: true }, slug: { type: String, default: '' } });
const router = useRouter();
const valid = computed(() => /^\d{1,9}$/.test(props.id));
const r = useRequest(() => (valid.value ? api.get(`/public/conventions/${props.id}`) : Promise.reject(new Error('bad id'))), { deps: () => props.id });
const c = computed(() => r.data.value);
const missing = computed(() => !valid.value || (r.error.value && (!isApiError(r.error.value) || r.error.value.status === 404)));
watch(c, (v) => {
    if (!v) return;
    if (props.slug !== v.slug) router.replace(`/convention/${v.code}/${v.slug}`);
    document.title = `${v.name} · TattooMe`;
    const where = [v.locationName, v.city, v.state].filter(Boolean).join(', ');
    document.querySelector('meta[name="description"]')?.setAttribute('content', `${v.name}${where ? ` · ${where}` : ''}. ${v.description}`.replace(/\s+/g, ' ').slice(0, 160));
});

const STATUS = {
    EXPIRED: { label: 'Expired', cls: 'bg-muted text-muted-foreground ring-border' },
    TODAY: { label: 'Today', cls: 'bg-accent-soft text-[oklch(0.55_0.15_50)] ring-accent/25 dark:text-accent' },
    LIVE: { label: 'Live', cls: 'bg-success-soft text-[oklch(0.48_0.09_168)] ring-success/25 dark:text-success' },
    SOON: { label: 'Soon', cls: 'bg-warning-soft text-[oklch(0.5_0.12_75)] ring-warning/30 dark:text-warning' },
    UPCOMING: { label: 'Upcoming', cls: 'bg-primary-soft text-primary ring-primary/20' },
};
const day = (ymd) => new Date(`${ymd}T00:00:00`);
const fmt = (d, o) => d.toLocaleDateString('en-US', o);
const safeHref = (u) => (u && /^https?:\/\//i.test(u) ? u : null);
const fullAddress = computed(() => (c.value ? [c.value.streetAddress, c.value.city, c.value.state, c.value.zip].filter(Boolean).join(', ') : ''));
const mapsUrl = computed(() => (fullAddress.value ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(fullAddress.value)}` : null));
const location = computed(() => [c.value?.city, c.value?.state].filter(Boolean).join(', '));
const dates = computed(() => (c.value ? `${fmt(day(c.value.startDate), { month: 'long', day: 'numeric', year: 'numeric' })} – ${fmt(day(c.value.endDate), { month: 'long', day: 'numeric', year: 'numeric' })}` : ''));
const shortDates = computed(() => (c.value ? `${fmt(day(c.value.startDate), { month: 'short', day: 'numeric' })} – ${fmt(day(c.value.endDate), { month: 'short', day: 'numeric', year: 'numeric' })}` : ''));
const eventDays = computed(() => (c.value ? Math.round((day(c.value.endDate) - day(c.value.startDate)) / 86_400_000) + 1 : 0));
const socials = computed(() =>
    c.value
        ? [
              { href: safeHref(c.value.website), label: 'Website', kind: 'web' },
              { href: safeHref(c.value.facebook), label: 'Facebook', kind: 'fb' },
              { href: safeHref(c.value.instagram), label: 'Instagram', kind: 'ig' },
              { href: mapsUrl.value, label: 'Map', kind: 'map' },
          ].filter((s) => s.href)
        : [],
);
const stats = computed(() =>
    c.value
        ? [
              ...(c.value.numberOfArtists ? [{ n: c.value.numberOfArtists, label: 'Tattoo Artists Attending' }] : []),
              ...(c.value.numberOfVendors ? [{ n: c.value.numberOfVendors, label: 'Vendor Booths' }] : []),
              { n: eventDays.value, label: eventDays.value === 1 ? 'Event Day' : 'Event Days' },
          ]
        : [],
);
const phoneHref = (p) => `tel:+1${String(p).replace(/\D/g, '').replace(/^1(?=\d{10}$)/, '')}`;
const contacts = computed(() =>
    c.value
        ? [
              ...(c.value.contactPerson ? [{ icon: User, label: 'Contact Person', text: c.value.contactPerson }] : []),
              ...(c.value.contactEmail ? [{ icon: Mail, label: 'Email', text: c.value.contactEmail, href: `mailto:${c.value.contactEmail}` }] : []),
              ...(c.value.phoneNumber ? [{ icon: Phone, label: 'Phone', text: formatPhone(c.value.phoneNumber), href: phoneHref(c.value.phoneNumber) }] : []),
          ]
        : [],
);
const grid = (n) => (n === 3 ? 'sm:grid-cols-3' : n === 2 ? 'sm:grid-cols-2' : '');
</script>

<template>
    <SitePage>
        <div v-if="missing" class="card mx-auto max-w-xl">
            <EmptyState :icon="CalendarX2" title="This convention isn't available" body="It may have been removed, or it hasn't been approved yet. Browse the current conventions instead.">
                <template #action>
                    <RouterLink to="/conventions" class="inline-flex h-9 items-center gap-1.5 rounded-lg border bg-card px-3.5 text-sm font-medium shadow-xs hover:bg-muted/70"><ArrowLeft class="size-4" /> All conventions</RouterLink>
                </template>
            </EmptyState>
        </div>
        <div v-else-if="!c" class="space-y-6" aria-busy="true" aria-label="Loading convention">
            <Skeleton class="h-4 w-32" />
            <div class="card grid gap-6 p-5 sm:p-8 lg:grid-cols-[7fr_5fr]">
                <div class="space-y-4"><Skeleton class="h-6 w-40" /><Skeleton class="h-10 w-3/4" /><Skeleton class="h-5 w-1/2" /><Skeleton class="h-11 w-56" /></div>
                <Skeleton class="aspect-[692/625] rounded-xl" />
            </div>
            <div class="grid gap-4 sm:grid-cols-3"><Skeleton v-for="i in 3" :key="i" class="h-24 rounded-xl" /></div>
            <Skeleton class="h-48 rounded-xl" />
        </div>
        <div v-else class="space-y-5">
            <RouterLink to="/conventions" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground"><ArrowLeft class="size-4" /> All conventions</RouterLink>
            <div class="space-y-6 sm:space-y-8">
                <section class="card relative isolate overflow-hidden p-5 sm:p-8">
                    <div aria-hidden="true" class="absolute inset-0 -z-10" style="background: radial-gradient(55% 80% at 0% 0%, color-mix(in oklch, var(--primary) 14%, transparent), transparent 70%), radial-gradient(45% 70% at 100% 100%, color-mix(in oklch, var(--accent) 12%, transparent), transparent 70%)" />
                    <div class="grid items-center gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:gap-10">
                        <div class="min-w-0 space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span :class="cn('inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold ring-1 ring-inset', STATUS[c.status].cls)"><span class="size-1.5 rounded-full bg-current" /> {{ STATUS[c.status].label }}</span>
                                <span v-if="c.eventId" class="inline-flex items-center gap-1.5 rounded-md bg-muted px-2 py-1 text-xs font-medium text-muted-foreground ring-1 ring-border ring-inset"><Tag class="size-3.5" /> Event ID: {{ c.eventId }}</span>
                                <span v-if="c.email" class="inline-flex max-w-full min-w-0 items-center gap-1.5 rounded-md bg-muted px-2 py-1 text-xs font-medium text-muted-foreground ring-1 ring-border ring-inset">
                                    <Mail class="size-3.5 shrink-0" /> Event Email: <a :href="`mailto:${c.email}`" class="truncate text-primary hover:underline">{{ c.email }}</a>
                                </span>
                            </div>
                            <h1 class="text-3xl font-semibold tracking-tight text-balance break-words sm:text-4xl">{{ c.name }}</h1>
                            <p class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[15px] text-muted-foreground">
                                <span v-if="location" class="inline-flex items-center gap-1.5"><MapPin class="size-4" /> {{ location }}</span>
                                <span class="inline-flex items-center gap-1.5"><CalendarDays class="size-4" /> {{ dates }}</span>
                            </p>
                            <div v-if="safeHref(c.tickets) || mapsUrl" class="flex flex-wrap gap-3 pt-1">
                                <a v-if="safeHref(c.tickets)" :href="safeHref(c.tickets)" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center gap-2 rounded-lg bg-primary px-5 text-[15px] font-medium text-primary-foreground transition-[filter] hover:brightness-[1.06]"><Ticket class="size-4" /> Buy Tickets</a>
                                <a v-if="mapsUrl" :href="mapsUrl" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center gap-2 rounded-lg border bg-card px-5 text-[15px] font-medium shadow-xs transition-colors hover:bg-muted/70"><Navigation class="size-4" /> Get Directions</a>
                            </div>
                        </div>
                        <a :href="c.bannerUrl ?? undefined" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-xl border bg-muted shadow-[var(--shadow-card)]">
                            <img v-if="c.bannerUrl" :src="c.bannerUrl" :alt="c.name" width="692" height="625" class="h-auto max-h-[32rem] w-full object-contain" />
                            <span v-else class="cover-empty block aspect-[692/625]" />
                        </a>
                    </div>
                </section>

                <section aria-label="Event stats" :class="cn('grid gap-3 sm:gap-4', grid(stats.length))">
                    <div v-for="s in stats" :key="s.label" class="card px-5 py-5 text-center">
                        <p class="text-3xl font-semibold tracking-tight tabular-nums">{{ s.n }}</p>
                        <p class="mt-1 text-[13px] font-medium tracking-wide text-muted-foreground uppercase">{{ s.label }}</p>
                    </div>
                </section>

                <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <div class="min-w-0 space-y-6">
                        <section class="card p-5 sm:p-6" aria-labelledby="about">
                            <h2 id="about" class="mb-3 text-lg font-semibold">About This Event</h2>
                            <p class="text-[15px] leading-relaxed break-words whitespace-pre-line text-foreground/80">{{ c.description }}</p>
                        </section>
                        <section v-if="c.images.length" class="card p-5 sm:p-6" aria-labelledby="gallery">
                            <h2 id="gallery" class="mb-4 text-lg font-semibold">Event Gallery</h2>
                            <ul class="grid grid-cols-2 gap-3 md:grid-cols-3">
                                <li v-for="img in c.images" :key="img.url">
                                    <a :href="img.url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border"><img :src="img.url" :alt="`${c.name} event image`" loading="lazy" class="aspect-square w-full object-cover transition-transform hover:scale-[1.03]" /></a>
                                </li>
                            </ul>
                        </section>
                    </div>
                    <aside class="min-w-0">
                        <div class="card space-y-1 p-5 sm:p-6 lg:sticky lg:top-24">
                            <h2 class="mb-4 text-lg font-semibold">Event Details</h2>
                            <div class="divide-y">
                                <template v-for="row in [
                                    c.locationName && { icon: MapPin, label: 'Venue Location', text: c.locationName },
                                    fullAddress && { icon: Navigation, label: 'Full Address', text: fullAddress },
                                    { icon: Clock, label: 'Event Dates', text: shortDates },
                                    c.boothInformation && { icon: Sparkles, label: 'Booth Info', text: c.boothInformation, pre: true },
                                ].filter(Boolean)" :key="row.label">
                                    <div class="flex gap-3 py-3 first:pt-0 last:pb-0">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary"><component :is="row.icon" class="size-4" /></span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ row.label }}</p>
                                            <div :class="cn('mt-0.5 text-sm font-medium break-words', row.pre && 'whitespace-pre-line')">{{ row.text }}</div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div v-if="socials.length" class="!mt-5 flex justify-center gap-2 border-t pt-4">
                                <a v-for="s in socials" :key="s.label" :href="s.href" target="_blank" rel="noopener noreferrer" :aria-label="s.label" :title="s.label" class="grid size-10 place-items-center rounded-full border bg-card text-muted-foreground transition-colors hover:border-primary/40 hover:text-primary">
                                    <Globe v-if="s.kind === 'web'" class="size-[18px]" />
                                    <svg v-else-if="s.kind === 'fb'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="size-[18px]"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2.4H8v3h2.6V21h2.9Z" /></svg>
                                    <svg v-else-if="s.kind === 'ig'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-[18px]"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="0.6" fill="currentColor" /></svg>
                                    <MapPin v-else class="size-[18px]" />
                                </a>
                            </div>
                        </div>
                    </aside>
                </div>

                <section v-if="contacts.length" aria-labelledby="contact" class="space-y-4">
                    <h2 id="contact" class="text-center text-xl font-semibold tracking-tight">Contact Information</h2>
                    <ul :class="cn('grid gap-3 sm:gap-4', contacts.length === 3 ? 'md:grid-cols-3' : contacts.length === 2 ? 'md:grid-cols-2' : 'mx-auto max-w-sm')">
                        <li v-for="x in contacts" :key="x.label" class="card flex flex-col items-center px-5 py-6 text-center">
                            <span class="mb-3 grid size-11 place-items-center rounded-full bg-primary-soft text-primary"><component :is="x.icon" class="size-5" /></span>
                            <h3 class="text-sm font-semibold">{{ x.label }}</h3>
                            <p class="mt-1 max-w-full text-sm break-words text-muted-foreground">
                                <a v-if="x.href" :href="x.href" class="text-primary hover:underline">{{ x.text }}</a>
                                <template v-else>{{ x.text }}</template>
                            </p>
                        </li>
                    </ul>
                </section>

                <section v-if="fullAddress" aria-labelledby="map" class="space-y-4">
                    <h2 id="map" class="text-center text-xl font-semibold tracking-tight">Location &amp; Navigation</h2>
                    <div class="card overflow-hidden p-1.5">
                        <iframe :title="`Map of ${fullAddress}`" :src="`https://www.google.com/maps?q=${encodeURIComponent(fullAddress)}&output=embed`" class="h-[320px] w-full rounded-lg border-0 sm:h-[380px]" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen />
                    </div>
                </section>
            </div>
        </div>
    </SitePage>
</template>
