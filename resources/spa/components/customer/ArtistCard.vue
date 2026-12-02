<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { BadgeCheck, MapPin, Store } from 'lucide-vue-next';
import { artistHref } from '@/lib/customer/constants';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/** Artist card used on booking pages (links to the in-panel profile). */
const props = defineProps({ artist: { type: Object, default: null } });
const place = computed(() => props.artist?.address || [props.artist?.city, props.artist?.state].filter(Boolean).join(', '));
</script>

<template>
    <Card v-if="artist" class="overflow-hidden">
        <div class="h-14 bg-gradient-to-r from-primary-soft via-accent-soft to-primary-soft" />
        <CardBody class="-mt-10 space-y-3">
            <div class="flex items-end gap-3">
                <UserAvatar :name="artist.name" :src="artist.avatarUrl" class="size-16 ring-4 ring-card" />
                <img v-if="artist.shopLogoUrl" :src="artist.shopLogoUrl" alt="" class="mb-1 size-9 rounded-lg border bg-card object-contain p-0.5" />
            </div>
            <div class="min-w-0">
                <RouterLink :to="artistHref(artist.id)" class="inline-flex items-center gap-1 font-semibold hover:text-primary">
                    {{ artist.name }}
                    <BadgeCheck v-if="artist.certified" class="size-4 text-primary" aria-label="Certified professional" />
                </RouterLink>
                <p v-if="artist.shopName" class="flex items-center gap-1.5 text-[13px] text-muted-foreground"><Store class="size-3.5" /> {{ artist.shopName }}</p>
                <p v-if="place" class="mt-0.5 flex items-start gap-1.5 text-[13px] text-muted-foreground"><MapPin class="mt-0.5 size-3.5 shrink-0" /> <span class="min-w-0 break-words">{{ place }}</span></p>
            </div>
        </CardBody>
    </Card>
</template>
