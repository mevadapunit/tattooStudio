<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { cn } from '@/lib/utils';

/**
 * Popover around a trigger (tattoome-next ui/popover). Slots: #trigger (as-child), default = body.
 * v-model:open optional. Closes when its trigger scrolls out of sight; never slides under the header.
 */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ align: { type: String, default: 'start' }, side: { type: String, default: 'bottom' }, class: { type: [String, Array, Object], default: null } });
const HEADER_PX = 56;
const triggerEl = ref(null);
let off = null;
watch(open, (v) => {
    off?.();
    off = null;
    if (!v) return;
    const el = triggerEl.value?.$el ?? triggerEl.value;
    const startTop = el?.getBoundingClientRect?.().top ?? 0;
    const onScroll = () => {
        const r = el?.getBoundingClientRect?.();
        if (!r || Math.abs(r.top - startTop) < 1) return;
        if (r.bottom < HEADER_PX || r.top > window.innerHeight) open.value = false;
    };
    window.addEventListener('scroll', onScroll, { capture: true, passive: true });
    off = () => window.removeEventListener('scroll', onScroll, { capture: true });
});
onBeforeUnmount(() => off?.());
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger ref="triggerEl" as-child><slot name="trigger" /></PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                :align="align"
                :side="side"
                :side-offset="6"
                :collision-padding="{ top: HEADER_PX + 8, right: 12, bottom: 12, left: 12 }"
                :class="
                    cn(
                        'popover-surface scrollbar-pretty max-h-[var(--reka-popover-content-available-height)] max-w-[calc(100vw-24px)] overflow-y-auto overscroll-contain p-3',
                        props.class,
                    )
                "
            >
                <slot :close="() => (open = false)" />
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
