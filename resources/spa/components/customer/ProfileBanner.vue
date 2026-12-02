<script setup>
import { computed, ref } from 'vue';

/**
 * Header picture of an artist's profile. Priority: the active scheduled banner → the permanent cover
 * → a collage of their latest public artwork (darkened) → the brand gradient. A broken image drops
 * to the next option.
 */
const props = defineProps({ banner: { type: String, default: null }, cover: { type: String, default: null }, collage: { type: Array, default: () => [] } });
const broken = ref(new Set());
const fail = (u) => (broken.value = new Set(broken.value).add(u));
const single = computed(() => [props.banner, props.cover].find((u) => u && !broken.value.has(u)));
const tiles = computed(() => (single.value ? [] : (props.collage ?? []).filter((u) => !broken.value.has(u)).slice(0, 3)));
</script>

<template>
    <div class="relative overflow-hidden bg-gradient-to-br from-primary-soft via-accent-soft to-primary-soft">
        <img v-if="single" :key="single" :src="single" alt="" class="size-full object-cover" @error="fail(single)" />
        <template v-else-if="tiles.length">
            <div :class="['grid size-full gap-0.5', tiles.length === 1 ? 'grid-cols-1' : tiles.length === 2 ? 'grid-cols-2' : 'grid-cols-3']" aria-hidden="true">
                <img v-for="u in tiles" :key="u" :src="u" alt="" loading="lazy" class="size-full object-cover" @error="fail(u)" />
            </div>
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/65 via-black/30 to-black/10" aria-hidden="true" />
        </template>
    </div>
</template>
