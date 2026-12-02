<script setup>
import { PlayCircle } from 'lucide-vue-next';

/** Card / row thumbnail: YouTube still, or a branded gradient with a play glyph. */
defineProps({ url: { type: String, default: null }, iconClass: { type: String, default: 'size-9' } });
</script>

<template>
    <div class="relative overflow-hidden bg-gradient-to-br from-primary/25 via-primary-soft to-accent-soft">
        <img v-if="url" :src="url" alt="" loading="lazy" class="absolute inset-0 size-full object-cover" />
        <div class="absolute inset-0 grid place-items-center">
            <PlayCircle :class="[iconClass, url ? 'text-white drop-shadow-md' : 'text-primary/70']" :stroke-width="1.5" />
        </div>
    </div>
</template>
