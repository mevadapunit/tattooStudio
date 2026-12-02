<script setup>
import { ref, watch } from 'vue';
import { cn } from '@/lib/utils';

/** Artwork image that never shows a broken icon: without an image, or when it fails, the TattooMe emblem on a dark tile. */
const props = defineProps({ src: { type: String, default: null }, alt: { type: String, default: '' }, class: { type: String, default: '' }, imgClass: { type: String, default: '' } });
const failed = ref(false);
watch(() => props.src, () => (failed.value = false));
</script>

<template>
    <span :class="cn('relative block size-full overflow-hidden bg-[#141414]', props.class)">
        <img v-if="src && !failed" :src="src" :alt="alt" loading="lazy" :class="cn('size-full object-cover', imgClass)" @error="failed = true" />
        <span v-else role="img" :aria-label="`${alt} (image unavailable)`" class="grid size-full place-items-center bg-[radial-gradient(circle_at_50%_40%,#262626,#111)]">
            <img src="/spa/brand/artist-profile/emblem.webp" alt="" aria-hidden="true" class="w-[38%] max-w-24 opacity-60" />
        </span>
    </span>
</template>
