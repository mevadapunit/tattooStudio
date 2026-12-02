<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowLeft, BadgeCheck, ImageOff, MapPin, MessageSquareQuote, Store, UserRound } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { bookHref, profileHref } from '@/lib/public/artists';
import { useArtist } from '@/lib/public/useArtist';
import SitePage from '@/components/public/SitePage.vue';
import ArtistMissing from '@/components/public/ArtistMissing.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/**
 * /a/{slug}/work (tattoome-next artist-work.tsx): the artist's artwork only, the link for an Instagram bio.
 * A short header (photo, name, shop, city) with "Request a quote" and "View profile", then the whole gallery.
 */
const props = defineProps({ username: { type: String, required: true } });
const r = useArtist(() => props.username, {
    suffix: '/work',
    meta: (a) => {
        const place = [a.city, a.state].filter(Boolean).join(', ');
        return {
            title: `Tattoo work by ${a.name}${place ? `, ${place}` : ''}`,
            description: `${a.artworkCount ? `${a.artworkCount} tattoos` : 'Tattoo portfolio'} by ${a.name}${a.shopName ? ` at ${a.shopName}` : ''} on TattooMe.${a.styles.length ? ` Styles: ${a.styles.slice(0, 5).join(', ')}.` : ''} Request a quote online.`,
        };
    },
});
const a = computed(() => r.data.value);
const place = computed(() => [a.value?.city, a.value?.state].filter(Boolean).join(', '));

const items = ref([]);
const meta = ref(null);
const loading = ref(true);
const more = ref(false);
async function load(page = 1) {
    page === 1 ? (loading.value = true) : (more.value = true);
    try {
        const res = await api.get(`/public/artists/${encodeURIComponent(a.value.username)}/artworks`, { page, pageSize: 24 });
        items.value = page === 1 ? res.data : [...items.value, ...res.data];
        meta.value = res.meta;
    } finally {
        loading.value = more.value = false;
    }
}
watch(() => a.value?.username, (u) => u && load(1), { immediate: true });
const zoom = ref(null);
</script>

<template>
    <SitePage>
        <div v-if="r.loading.value && !a" aria-busy="true" aria-label="Loading artwork">
            <Skeleton class="mb-3 h-4 w-24" />
            <div class="card mb-6 flex items-center gap-4 p-5">
                <Skeleton class="size-16 shrink-0 rounded-full sm:size-20" />
                <div class="flex-1 space-y-2">
                    <Skeleton class="h-7 w-48 max-w-full" />
                    <Skeleton class="h-4 w-72 max-w-full" />
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4"><Skeleton v-for="i in 8" :key="i" class="aspect-square rounded-lg" /></div>
        </div>
        <ArtistMissing v-else-if="!a" :gone="r.gone.value" class="!p-0" @retry="r.reload()" />
        <div v-else class="pb-6">
            <RouterLink to="/artist-profile" class="mb-3 inline-flex animate-page items-center gap-1 text-[13px] font-medium text-muted-foreground transition-colors hover:text-foreground"><ArrowLeft class="size-3.5" /> All artists</RouterLink>
            <div class="card mb-6 flex animate-page flex-col gap-4 p-5 sm:flex-row sm:items-center">
                <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-16 shrink-0 text-lg sm:size-20" />
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Tattoo work by</p>
                    <h1 class="flex items-center gap-1.5 text-2xl font-semibold tracking-tight">
                        <span class="truncate">{{ a.name }}</span>
                        <BadgeCheck v-if="a.certified" class="size-5 shrink-0 text-primary" aria-label="Certified professional" />
                    </h1>
                    <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                        <span v-if="a.shopName" class="inline-flex items-center gap-1"><Store class="size-3.5" /> {{ a.shopName }}</span>
                        <span v-if="place" class="inline-flex items-center gap-1"><MapPin class="size-3.5" /> {{ place }}</span>
                        <span v-if="a.styles.length">{{ a.styles.slice(0, 4).join(' · ') }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 sm:flex-col sm:items-stretch">
                    <Button :to="bookHref(a.ref)"><MessageSquareQuote /> Request a quote</Button>
                    <Button variant="outline" :to="profileHref(a.username)"><UserRound /> View profile</Button>
                </div>
            </div>
            <Card>
                <CardHeader title="Gallery" :description="a.artworkCount ? `${a.artworkCount} piece${a.artworkCount === 1 ? '' : 's'}` : undefined" />
                <CardBody>
                    <div v-if="loading" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4"><Skeleton v-for="i in 6" :key="i" class="aspect-square rounded-lg" /></div>
                    <EmptyState v-else-if="!items.length" :icon="ImageOff" title="No public work yet" body="This artist hasn't shared their portfolio here yet." class="py-8" />
                    <template v-else>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                            <button v-for="(w, i) in items" :key="w.id" type="button" class="group relative aspect-square overflow-hidden rounded-lg bg-muted" @click="zoom = i">
                                <img v-if="w.imageUrl" :src="w.imageUrl" :alt="w.title" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105" />
                                <span class="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-2 pt-6 pb-1.5 text-left text-xs font-medium text-white opacity-0 transition-opacity group-hover:opacity-100">{{ w.title }}</span>
                            </button>
                        </div>
                        <div v-if="(meta?.page ?? 1) < (meta?.pageCount ?? 1)" class="mt-4 text-center">
                            <Button variant="outline" size="sm" :loading="more" loading-text="Loading" @click="load(meta.page + 1)">Load more</Button>
                        </div>
                        <Lightbox v-model:index="zoom" :images="items.map((w) => w.imageUrl)" alt="Artwork" />
                    </template>
                </CardBody>
            </Card>
        </div>
    </SitePage>
</template>
