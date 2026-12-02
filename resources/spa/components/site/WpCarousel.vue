<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-vue-next';
import { media } from '@/lib/site/links';
import WpLink from './WpLink.vue';

/** The home page's sliding "Tattoo Styles" / "Tattoo Subjects" strips (WordPress "Carousel Slider"). */
const props = defineProps({ items: { type: Array, default: () => [] }, autoplay: { type: Boolean, default: true } });
const track = ref(null);
const paused = ref(false);
const userStopped = ref(null);
const reduced = ref(false);
const stopped = () => userStopped.value ?? reduced.value;
let mq = null;
const onMq = () => (reduced.value = mq.matches);

function step(dir) {
    const el = track.value;
    if (!el) return;
    const card = el.querySelector('[data-slide]');
    const by = (card?.offsetWidth ?? 200) + 10;
    const atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4;
    if (dir === 1 && atEnd) el.scrollTo({ left: 0, behavior: 'smooth' });
    else if (dir === -1 && el.scrollLeft <= 0) el.scrollTo({ left: el.scrollWidth, behavior: 'smooth' });
    else el.scrollBy({ left: dir * by, behavior: 'smooth' });
}
let timer = null;
function sync() {
    clearInterval(timer);
    timer = null;
    if (props.autoplay && !paused.value && !stopped()) timer = setInterval(() => step(1), 5000);
}
onMounted(() => {
    mq = window.matchMedia('(prefers-reduced-motion: reduce)');
    reduced.value = mq.matches;
    mq.addEventListener('change', onMq);
    sync();
});
watch([paused, userStopped, reduced, () => props.autoplay], sync);
onBeforeUnmount(() => {
    clearInterval(timer);
    mq?.removeEventListener('change', onMq);
});
const srcOf = (it) => media(it.popup && it.href ? it.href : it.src);
</script>

<template>
    <div
        class="group/car relative mb-6 px-0 md:-mx-14 md:px-14"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        @focusin="paused = true"
        @focusout="paused = false"
    >
        <div ref="track" class="flex snap-x snap-mandatory gap-2.5 overflow-x-auto scroll-smooth [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <div
                v-for="(it, i) in items"
                :key="i"
                data-slide
                class="w-[calc((100%-20px)/3)] shrink-0 snap-start sm:w-[calc((100%-10px)/2)] lg:w-[calc((100%-20px)/3)] xl:w-[calc((100%-30px)/4)]"
            >
                <component :is="it.href && !it.popup ? WpLink : it.href ? 'a' : 'div'" v-bind="it.href && !it.popup ? { href: it.href } : it.href ? { href: media(it.href), target: '_blank', rel: 'noopener' } : {}" class="block">
                    <img v-if="srcOf(it)" :src="srcOf(it)" :alt="it.alt || it.title || ''" width="600" height="600" loading="lazy" class="aspect-square w-full object-cover" />
                    <span v-if="it.title" class="mt-2 block text-center font-[family-name:var(--wp-yeseva)] text-[13px] text-[#0d0d0d]">{{ it.title }}</span>
                </component>
            </div>
        </div>
        <button type="button" aria-label="Previous" class="absolute top-1/2 left-0 hidden -translate-y-1/2 text-[#767676] transition-colors hover:text-[#00d1b2] md:block" @click="step(-1)">
            <ChevronLeft class="size-10" />
        </button>
        <button type="button" aria-label="Next" class="absolute top-1/2 right-0 hidden -translate-y-1/2 text-[#767676] transition-colors hover:text-[#00d1b2] md:block" @click="step(1)">
            <ChevronRight class="size-10" />
        </button>
        <button
            v-if="autoplay"
            type="button"
            :aria-label="stopped() ? 'Play slideshow' : 'Pause slideshow'"
            class="absolute top-2 right-2 grid size-8 place-items-center rounded-full bg-white/90 text-[#555] shadow-sm transition-colors hover:text-[#00d1b2] md:right-16"
            @click="userStopped = !stopped()"
        >
            <Play v-if="stopped()" class="size-4" /><Pause v-else class="size-4" />
        </button>
    </div>
</template>
