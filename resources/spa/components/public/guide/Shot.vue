<script setup>
import { computed, inject } from 'vue';
import { Info, ZoomIn } from 'lucide-vue-next';
import { useMergedAttrs } from '@/lib/attrs';
import { OPEN_SHOT, SHOTS, shotUrl } from './shots';

/** Numbered screenshot (Laravel imageN) with its step tag and caption; click to enlarge. */
defineOptions({ inheritAttrs: false });
const props = defineProps({ n: { type: [Number, String], required: true }, tag: { type: String, required: true } });
const { cls, rest } = useMergedAttrs('mt-3 overflow-hidden rounded-xl border bg-muted/40');
const open = inject(OPEN_SHOT, () => {});
const shot = computed(() => SHOTS[Number(props.n) - 1]);
</script>

<template>
    <figure :class="cls" v-bind="rest">
        <div class="flex items-center justify-between gap-2 px-3 py-2">
            <span class="rounded-md bg-accent-soft px-2 py-0.5 text-xs font-medium text-accent ring-1 ring-inset ring-accent/30">{{ tag }}</span>
            <span class="hidden items-center gap-1 text-xs text-muted-foreground sm:inline-flex"><ZoomIn class="size-3.5" /> Click to enlarge</span>
        </div>
        <button type="button" class="group block w-full cursor-zoom-in border-y bg-white" :aria-label="`Enlarge screenshot: ${shot[2]}`" @click="open(Number(n))">
            <img :src="shotUrl(n)" :alt="shot[2]" :width="shot[0]" :height="shot[1]" loading="lazy" decoding="async" class="h-auto w-full transition-opacity group-hover:opacity-90" />
        </button>
        <figcaption class="flex gap-2 px-3 py-2.5 text-[13px] text-muted-foreground">
            <Info class="mt-0.5 size-3.5 shrink-0 text-primary" />
            <span class="min-w-0"><slot /></span>
        </figcaption>
    </figure>
</template>
