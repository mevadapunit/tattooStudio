<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { ArrowDown, ArrowUp } from 'lucide-vue-next';

// Round buttons at the bottom right of every public page: ↑ back to the top, ↓ to the next section.
const up = ref(false);
const down = ref(true);
const behavior = () => (window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth');
let raf = 0;
const check = () => {
    raf = 0;
    const y = window.scrollY;
    const max = document.documentElement.scrollHeight - window.innerHeight;
    up.value = y > window.innerHeight * 0.6;
    down.value = max - y > 80;
};
const onScroll = () => {
    if (!raf) raf = requestAnimationFrame(check);
};
onMounted(() => {
    check();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
});
onBeforeUnmount(() => {
    cancelAnimationFrame(raf);
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('resize', onScroll);
});
function sectionTops() {
    const els = document.querySelectorAll('#main > section, #main > .tm-home > section, #main > div > section, footer');
    return Array.from(els, (el) => el.getBoundingClientRect().top + window.scrollY)
        .filter((y) => y > 0)
        .sort((a, b) => a - b);
}
const toTop = () => window.scrollTo({ top: 0, behavior: behavior() });
function next() {
    const y = window.scrollY;
    const offset = 80;
    const target = sectionTops().find((t) => t - offset > y + 8);
    window.scrollTo({ top: target !== undefined ? target - offset : y + window.innerHeight * 0.85, behavior: behavior() });
}
</script>

<template>
    <div class="tm-scrollbtns">
        <button type="button" class="tm-scrollbtn" aria-label="Back to top" :data-off="up ? undefined : ''" :tabindex="up ? 0 : -1" @click="toTop">
            <ArrowUp class="size-5" />
        </button>
        <button type="button" class="tm-scrollbtn" aria-label="Next section" :data-off="down ? undefined : ''" :tabindex="down ? 0 : -1" @click="next">
            <ArrowDown class="size-5" />
        </button>
    </div>
</template>
