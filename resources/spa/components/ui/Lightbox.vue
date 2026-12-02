<script setup>
import { ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';

/** Full-screen image viewer. v-model:index = open image (null = closed). images: [url] */
const index = defineModel('index', { type: Number, default: null });
const props = defineProps({ images: { type: Array, required: true }, alt: { type: String, default: 'Image' } });
const step = (d) => (index.value = (index.value + d + props.images.length) % props.images.length);
</script>

<template>
    <DialogRoot :open="index !== null" @update:open="(v) => !v && (index = null)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/90 data-[state=open]:animate-fade-in" />
            <DialogContent class="fixed inset-0 z-50 grid place-items-center p-4 outline-none" @keydown.left="step(-1)" @keydown.right="step(1)">
                <DialogTitle class="sr-only">{{ alt }}</DialogTitle>
                <img v-if="index !== null" :src="images[index]" :alt="alt" class="max-h-[88dvh] max-w-full animate-pop rounded-lg object-contain" />
                <DialogClose class="absolute right-4 top-4 grid size-10 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Close"><X class="size-5" /></DialogClose>
                <template v-if="images.length > 1">
                    <button type="button" class="absolute left-4 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Previous" @click="step(-1)"><ChevronLeft class="size-5" /></button>
                    <button type="button" class="absolute right-4 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Next" @click="step(1)"><ChevronRight class="size-5" /></button>
                </template>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
