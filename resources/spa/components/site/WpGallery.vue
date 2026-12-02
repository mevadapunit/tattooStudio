<script setup>
import { computed, ref } from 'vue';
import { ExternalLink } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { media } from '@/lib/site/links';
import WpLink from './WpLink.vue';

/** Searchable image grid (the Styles and Subjects pages; WordPress "Photo Gallery" plugin). */
const props = defineProps({
    items: { type: Array, default: () => [] },
    search: Boolean,
    template: { type: String, default: '' },
    cols: { type: Number, default: 4 },
    itemW: { type: Number, default: undefined },
    class: { type: String, default: '' },
});
const q = ref('');
const dq = computed(() => q.value.trim().toLowerCase());
const shown = computed(() => (dq.value ? props.items.filter((i) => `${i.title ?? ''} ${i.alt ?? ''} ${i.tags ?? ''}`.toLowerCase().includes(dq.value)) : props.items));
const cards = computed(() => props.template?.includes('modern-cards'));
const n = computed(() => Math.min(Math.max(props.cols || 4, 1), 6));
</script>

<template>
    <div :class="cn('mx-auto mb-8 w-full max-w-[840px] px-4 sm:px-0', props.class)">
        <input
            v-if="search"
            v-model="q"
            type="search"
            maxlength="100"
            placeholder="Search Images"
            aria-label="Search images"
            class="mb-5 h-9 w-full rounded-[3px] border border-[#ccc] bg-white px-2.5 font-[family-name:var(--wp-poppins)] text-[13px] text-[#333] focus:border-[#94a3b8] sm:max-w-[300px]"
        />
        <div
            :class="cn('grid gap-5', n > 1 ? 'grid-cols-2 sm:grid-cols-[repeat(var(--n),minmax(0,1fr))]' : 'grid-cols-1')"
            :style="{ '--n': String(Math.min(n, 4)), maxWidth: n === 1 && itemW ? `${itemW}px` : undefined }"
        >
            <div v-for="(it, i) in shown" :key="`${it.src}-${i}`" class="group relative">
                <WpLink :href="it.href ?? media(it.src)" :target="it.href ? undefined : '_blank'" class="block">
                    <img
                        v-if="it.src"
                        :src="media(it.src)"
                        :alt="it.alt || it.title || ''"
                        :width="it.w ?? 432"
                        :height="it.h ?? 432"
                        loading="lazy"
                        :class="cn('w-full bg-[#f8fafc]', cards ? (n === 1 ? 'aspect-[4/3] object-cover' : 'aspect-square object-cover') : 'aspect-square object-contain')"
                    />
                    <template v-if="it.title">
                        <span
                            v-if="cards"
                            class="pointer-events-none absolute inset-x-0 bottom-0 bg-black/70 px-3 py-2 text-center font-[family-name:var(--wp-yeseva)] text-[15px] text-white opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
                            >{{ it.title }}</span
                        >
                        <span v-else class="block bg-[#f8fafc] px-2 py-2.5 text-center font-[family-name:var(--wp-yeseva)] text-[13px] text-[#1e293b]">{{ it.title }}</span>
                    </template>
                </WpLink>
                <span v-if="it.href && cards" aria-hidden="true" class="absolute top-2 right-2 grid size-6 place-items-center rounded-full bg-[#94a3b8]/80 text-white">
                    <ExternalLink class="size-3.5" />
                </span>
            </div>
        </div>
        <p v-if="!shown.length" class="py-10 text-center text-[#666]">No images match “{{ q }}”.</p>
    </div>
</template>
