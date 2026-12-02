<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { cn } from '@/lib/utils';

// "Slides with scroll" sections (components/wp/scroll-slides.tsx). On computers the section stays pinned
// and the slides move sideways as the visitor scrolls down; on phones, in the editor and for reduced motion
// it is a row of cards you swipe (scroll-snap). Slides are passed as the `slides` array of vnodes.
const props = defineProps({ intro: { type: Array, default: null }, slides: { type: Array, default: () => [] }, edit: Boolean });
const outer = ref(null);
const track = ref(null);
const pinned = ref(false);
const dist = ref(0);
const progress = ref(0);
const active = computed(() => Math.round(progress.value * (props.slides.length - 1)));
let mq = null;
let ro = null;
let raf = 0;
const syncPin = () => (pinned.value = !!mq?.matches && props.slides.length > 1);
const measure = () => (dist.value = Math.max(0, (track.value?.scrollWidth ?? 0) - window.innerWidth));
const onScroll = () => {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(() => {
        if (!dist.value) return;
        const top = outer.value?.getBoundingClientRect().top ?? 0;
        progress.value = Math.min(1, Math.max(0, -top / dist.value));
    });
};
onMounted(() => {
    if (props.edit) return;
    mq = window.matchMedia('(min-width: 1024px) and (prefers-reduced-motion: no-preference)');
    syncPin();
    mq.addEventListener('change', syncPin);
});
watch(pinned, async (p) => {
    ro?.disconnect();
    window.removeEventListener('resize', measure);
    window.removeEventListener('scroll', onScroll);
    if (!p) return;
    await nextTick();
    measure();
    ro = new ResizeObserver(measure);
    if (track.value) ro.observe(track.value);
    window.addEventListener('resize', measure);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});
onBeforeUnmount(() => {
    mq?.removeEventListener('change', syncPin);
    ro?.disconnect();
    window.removeEventListener('resize', measure);
    window.removeEventListener('scroll', onScroll);
    cancelAnimationFrame(raf);
});
const Nodes = (p) => p.nodes;
</script>

<template>
    <div ref="outer" class="relative" :style="pinned && dist ? { height: `calc(100vh + ${dist}px)` } : undefined">
        <div :class="pinned ? 'sticky top-0 flex h-screen flex-col justify-center overflow-hidden' : 'py-10'">
            <div v-if="intro && intro.length" :class="pinned ? 'pb-6' : 'pb-4'">
                <div class="mx-auto max-w-[1232px] px-4 sm:px-5"><Nodes :nodes="intro" /></div>
            </div>
            <div
                ref="track"
                :class="cn('flex gap-6', pinned ? 'will-change-transform px-[8vw]' : 'scrollbar-none snap-x snap-mandatory overflow-x-auto scroll-px-4 px-4 pb-4 sm:px-5')"
                :style="pinned ? { transform: `translate3d(${-progress * dist}px,0,0)` } : undefined"
            >
                <div
                    v-for="(s, i) in slides"
                    :key="i"
                    aria-roledescription="slide"
                    :aria-label="`${i + 1} of ${slides.length}`"
                    :class="
                        cn(
                            'shrink-0 overflow-hidden rounded-2xl shadow-[0_18px_50px_-20px_rgba(0,0,0,.35)] transition-[transform,opacity] duration-500',
                            pinned ? 'flex min-h-[60vh] w-[min(84vw,1080px)] flex-col justify-center' : 'w-[85%] snap-center sm:w-[60%] lg:w-[40%]',
                            pinned && i !== active && 'scale-[.96] opacity-70',
                        )
                    "
                >
                    <div class="h-full p-6 sm:p-10 [&>div]:h-full"><Nodes :nodes="[s]" /></div>
                </div>
            </div>
            <div v-if="pinned && slides.length > 1" class="mx-auto mt-8 flex items-center gap-2" aria-hidden="true">
                <span v-for="(_, i) in slides" :key="i" :class="cn('h-1.5 rounded-full bg-current transition-all duration-300', i === active ? 'w-8 opacity-90' : 'w-3 opacity-30')" />
            </div>
        </div>
    </div>
</template>
