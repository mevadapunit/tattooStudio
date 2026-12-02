<script setup>
import { Film } from 'lucide-vue-next';

/** 16:9 player: uploaded video (no download, like Blade) or a YouTube / Vimeo embed. */
defineProps({ kind: { type: String, default: 'none' }, videoUrl: { type: String, default: null }, link: { type: String, default: null }, title: { type: String, default: 'Tutorial' } });
</script>

<template>
    <div class="relative aspect-video w-full overflow-hidden rounded-xl bg-black shadow-[var(--shadow-card)]">
        <video
            v-if="kind === 'video' && videoUrl"
            :key="videoUrl"
            :src="videoUrl"
            controls
            controlslist="nodownload"
            disablepictureinpicture
            playsinline
            preload="metadata"
            class="absolute inset-0 size-full bg-black object-contain"
            @contextmenu.prevent
        />
        <iframe
            v-else-if="link"
            :key="link"
            :src="link"
            :title="title"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
            allowfullscreen
            class="absolute inset-0 size-full border-0"
        />
        <div v-else class="absolute inset-0 grid place-items-center text-white/70">
            <div class="flex flex-col items-center gap-2 text-sm"><Film class="size-8" /> No video available</div>
        </div>
    </div>
</template>
