<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { BadgeCheck, MapPin, UserRound } from 'lucide-vue-next';
import { profileHref } from '@/lib/public/artists';

/**
 * One /artist-profile card (tattoome-next artist-directory.tsx ArtistTile / ImageTile): picture, name (verified),
 * shop, city, "Starting at $x/hr" and years. `image` = an ImageCard (tags above the name, square picture).
 */
const props = defineProps({ artist: { type: Object, required: true }, image: { type: Object, default: null } });
const href = computed(() => profileHref(props.artist.username));
const pic = computed(() => (props.image ? props.image.imageUrl : props.artist.avatarUrl ?? props.artist.coverImages?.[0] ?? null));
const tags = computed(() => (props.image ? [props.image.style, props.image.subject, props.image.placement].filter(Boolean).join(' · ') : ''));
const place = computed(() => [props.artist.city, props.artist.state].filter(Boolean).join(', '));
</script>

<template>
    <article class="group flex flex-col overflow-hidden rounded-2xl border border-white/15 bg-black transition hover:border-[var(--tm-acc,#c9a24b)]">
        <RouterLink :to="href" tabindex="-1" aria-hidden="true">
            <span :class="['relative block overflow-hidden bg-[#2a2a2a]', image ? 'aspect-square' : 'aspect-[5/4]']">
                <img v-if="pic" :src="pic" :alt="image ? image.title : ''" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.04]" />
                <span v-else aria-hidden="true" class="absolute inset-0 grid place-items-end justify-center text-[#3a3a3a]">
                    <UserRound class="size-[85%] translate-y-[12%]" :stroke-width="1.2" fill="currentColor" />
                </span>
            </span>
        </RouterLink>
        <div class="flex flex-1 flex-col p-4">
            <p v-if="tags" class="mb-2 truncate text-[12px] text-[var(--tm-acc,#c9a24b)]">{{ tags }}</p>
            <p class="flex min-w-0 items-center gap-2">
                <RouterLink :to="href" class="truncate text-[15px] font-semibold text-white underline underline-offset-4 hover:text-[var(--tm-acc,#c9a24b)]">{{ artist.name }}</RouterLink>
                <BadgeCheck v-if="artist.certified" class="size-[18px] shrink-0 fill-white text-[#111]" aria-label="Verified artist" />
            </p>
            <p class="mt-1 truncate text-[13px] text-white/60">{{ artist.shopName ?? 'N/A' }}</p>
            <p v-if="place" class="mt-3 flex items-center gap-2 text-[13px] text-white/85">
                <MapPin class="size-4 shrink-0" aria-hidden="true" />
                <span class="truncate">{{ place }}</span>
            </p>
            <div class="mt-auto flex items-end justify-between gap-2 pt-4">
                <p class="text-[13px] text-white/80">
                    <template v-if="artist.hourlyRate != null">Starting at <strong class="text-[18px] text-white">${{ artist.hourlyRate.toLocaleString() }}/hr</strong></template>
                    <span v-else class="text-white/50">Rate on request</span>
                </p>
                <span v-if="artist.yearsInTrade != null" class="shrink-0 text-[12px] text-white/55">{{ artist.yearsInTrade }} years</span>
            </div>
        </div>
    </article>
</template>
