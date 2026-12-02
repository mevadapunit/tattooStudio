<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ArrowRight } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import WpLink from '../WpLink.vue';
import SectionHead from './SectionHead.vue';
import { fullSize, listHref, plain } from './extract';

/* Creative slides: large cards you drag, swipe or step through with the arrows; the row drifts sideways
   as the section passes through the screen (home-showcase.tsx PinnedGallery). */
const props = defineProps({ g: { type: Object, required: true } });
const WRAP = 'mx-auto w-full max-w-[1320px] px-5 lg:px-8';
const sec = ref(null);
const drift = ref(null);
const track = ref(null);
const bar = ref(null);
const items = computed(() => props.g.items.slice(0, 12));
const all = computed(() => listHref(props.g.items));
const title = computed(() => (props.g.title ? plain(props.g.title) : 'Gallery'));
const offs = [];
let stopWheel = () => {};

onMounted(() => {
    const el = track.value;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Progress line follows the row's own scrolling.
    let raf1 = 0;
    const update = () => {
        raf1 = 0;
        const max = el.scrollWidth - el.clientWidth;
        if (bar.value) bar.value.style.transform = `scaleX(${max > 0 ? Math.max(0.06, el.scrollLeft / max).toFixed(4) : 1})`;
    };
    const on = () => {
        if (!raf1) raf1 = requestAnimationFrame(update);
    };
    update();
    el.addEventListener('scroll', on, { passive: true });
    window.addEventListener('resize', on);
    offs.push(() => {
        cancelAnimationFrame(raf1);
        el.removeEventListener('scroll', on);
        window.removeEventListener('resize', on);
    });

    // Sideways drift while the page scrolls past.
    if (!reduce) {
        let raf2 = 0;
        const upd = () => {
            raf2 = 0;
            const r = sec.value.getBoundingClientRect();
            if (r.bottom < 0 || r.top > window.innerHeight) return;
            const p = (window.innerHeight - r.top) / (window.innerHeight + r.height);
            if (drift.value) drift.value.style.transform = `translate3d(${((0.5 - p) * 140).toFixed(1)}px, 0, 0)`;
        };
        const on2 = () => {
            if (!raf2) raf2 = requestAnimationFrame(upd);
        };
        upd();
        window.addEventListener('scroll', on2, { passive: true });
        offs.push(() => {
            cancelAnimationFrame(raf2);
            window.removeEventListener('scroll', on2);
        });
    }

    // Mouse wheel over the gallery moves the cards sideways; at the ends the page scrolls again.
    let target = el.scrollLeft;
    let raf3 = 0;
    const animate = () => {
        const d = target - el.scrollLeft;
        if (Math.abs(d) < 1) {
            el.scrollLeft = target;
            raf3 = 0;
            return;
        }
        const before = el.scrollLeft;
        el.scrollLeft += Math.sign(d) * Math.max(1, Math.abs(d) * 0.16);
        if (el.scrollLeft === before) {
            raf3 = 0;
            return;
        }
        raf3 = requestAnimationFrame(animate);
    };
    stopWheel = () => {
        cancelAnimationFrame(raf3);
        raf3 = 0;
    };
    const onWheel = (e) => {
        if (Math.abs(e.deltaX) > Math.abs(e.deltaY) || e.ctrlKey) return;
        const max = el.scrollWidth - el.clientWidth;
        if (!raf3) target = el.scrollLeft;
        const dy = e.deltaMode === 1 ? e.deltaY * 32 : e.deltaY;
        if ((target <= 1 && dy < 0) || (target >= max - 1 && dy > 0)) return;
        e.preventDefault();
        target = Math.min(max, Math.max(0, target + dy * 1.1));
        if (reduce) el.scrollLeft = target;
        else if (!raf3) raf3 = requestAnimationFrame(animate);
    };
    const enter = (e) => e.pointerType === 'mouse' && el.classList.add('is-wheel');
    const leave = () => el.classList.remove('is-wheel');
    el.addEventListener('wheel', onWheel, { passive: false });
    el.addEventListener('pointerenter', enter);
    el.addEventListener('pointerleave', leave);
    offs.push(() => {
        el.removeEventListener('wheel', onWheel);
        el.removeEventListener('pointerenter', enter);
        el.removeEventListener('pointerleave', leave);
        cancelAnimationFrame(raf3);
    });

    // Drag with the mouse (touch screens swipe natively).
    let startX = 0;
    let startLeft = 0;
    let moved = false;
    let down = false;
    const onDown = (e) => {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        down = true;
        moved = false;
        startX = e.clientX;
        startLeft = el.scrollLeft;
    };
    const onMove = (e) => {
        if (!down) return;
        const dx = e.clientX - startX;
        if (!moved && Math.abs(dx) < 6) return;
        if (!moved) {
            moved = true;
            stopWheel();
            el.classList.add('is-drag');
        }
        el.scrollLeft = startLeft - dx;
    };
    const onUp = () => {
        if (!down) return;
        down = false;
        el.classList.remove('is-drag');
    };
    const onClick = (e) => {
        if (moved) {
            e.preventDefault();
            e.stopPropagation();
            moved = false;
        }
    };
    el.addEventListener('pointerdown', onDown);
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    el.addEventListener('click', onClick, true);
    offs.push(() => {
        el.removeEventListener('pointerdown', onDown);
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        el.removeEventListener('click', onClick, true);
    });
});
onBeforeUnmount(() => offs.forEach((f) => f()));

function step(dir) {
    const el = track.value;
    const card = el?.querySelector('.tm-gcard');
    if (!el || !card) return;
    stopWheel();
    el.scrollBy({ left: dir * (card.offsetWidth + 22) * 2, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}
</script>

<template>
    <section ref="sec" data-fx="none" class="tm-sec overflow-hidden">
        <div :class="WRAP">
            <SectionHead label="Gallery" :title="g.title" title-as-label>
                <template #action>
                    <div class="flex items-center gap-3">
                        <WpLink v-if="all" :href="all" class="tm-link-arrow group/v">
                            {{ `All ${title.toLowerCase()}` }}
                            <ArrowRight class="size-4 transition-transform group-hover/v:translate-x-1" />
                        </WpLink>
                        <button type="button" aria-label="Previous" class="tm-arrow ml-3" @click="step(-1)"><ArrowRight class="size-5 rotate-180" /></button>
                        <button type="button" aria-label="Next" class="tm-arrow" @click="step(1)"><ArrowRight class="size-5" /></button>
                    </div>
                </template>
            </SectionHead>
        </div>
        <div ref="drift" class="will-change-transform" data-rv>
            <div ref="track" class="tm-slider" role="region" :aria-label="title">
                <div v-for="(it, i) in items" :key="i" class="tm-gcard">
                    <component :is="it.href && !it.popup ? WpLink : 'div'" v-bind="it.href && !it.popup ? { href: it.href, 'aria-label': it.title } : {}" :class="it.href && !it.popup ? 'block size-full' : 'contents'">
                        <span class="tm-gcard-pic">
                            <img v-if="fullSize(it.src)" :src="fullSize(it.src)" :alt="it.alt || it.title || ''" loading="lazy" class="absolute inset-0 size-full object-cover" />
                        </span>
                        <span aria-hidden="true" class="tm-gcard-shade" />
                        <span class="tm-gcard-cap">
                            <span class="tm-gcard-n">{{ String(i + 1).padStart(2, '0') }}</span>
                            <span class="tm-gcard-t">{{ it.title }}</span>
                        </span>
                    </component>
                </div>
                <WpLink v-if="all" :href="all" class="tm-gcard tm-gcard-more group/m">
                    <span class="tm-h2 block">{{ `Explore all ${title.toLowerCase()}` }}</span>
                    <span
                        class="mt-6 grid size-14 place-items-center rounded-full border border-[var(--tm-line)] transition-colors group-hover/m:border-[var(--tm-acc)] group-hover/m:bg-[var(--tm-acc)] group-hover/m:text-[var(--tm-acc-fg)]"
                    >
                        <ArrowRight class="size-5" />
                    </span>
                </WpLink>
            </div>
        </div>
        <div :class="cn(WRAP, 'mt-8')">
            <div class="tm-progress"><span ref="bar" /></div>
        </div>
    </section>
</template>
