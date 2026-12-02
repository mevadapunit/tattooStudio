<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useSlots, watch } from 'vue';
import { ArrowRight } from 'lucide-vue-next';
import { media, wpHref, wpHtml } from '@/lib/site/links';
import { site } from '@/lib/site/store';
import { fluid, wpFont } from '@/lib/site/style';
import WpLink from './WpLink.vue';
import WpNav from './WpNav.vue';

/**
 * Dark hero with the menu on top (components/wp/wp-hero.tsx). Without a title it is just the menu band.
 * `hero.title` / `hero.intro` are HTML from the admin editor; the `title` prop / default slot (code) win over them.
 */
const props = defineProps({
    hero: { type: Object, default: null },
    title: { type: String, default: undefined },
    compact: Boolean,
    home: Boolean,
});
const slots = useSlots();
const HERO_BG = '/spa/site/wp-content/uploads/2025/02/Dark-Art-Photography.jpg';
const s = computed(() => props.hero?.s ?? {});
const ts = computed(() => props.hero?.ts ?? {});
const bgStyle = computed(() => ({ backgroundImage: `url("${media(s.value.backgroundImage ?? HERO_BG)}")`, backgroundPosition: s.value.backgroundPosition ?? '67% 31%' }));
const ov = computed(() => (s.value.overlay ?? 'rgb(0, 0, 0)/0.6').split('/'));
const htmlTitle = computed(() => (props.title === undefined && props.hero?.title ? props.hero.title : null));
const heading = computed(() => props.title ?? props.hero?.title);
const introHtml = computed(() => (!slots.default && props.hero?.intro ? wpHtml(props.hero.intro) : null));
const hasIntro = computed(() => !!slots.default || !!introHtml.value);
const theme = computed(() => site.chrome.theme);
const fresh = computed(() => theme.value.design !== 'classic');
const anim = computed(() => fresh.value && theme.value.animations);

const root = ref(null);
const titleEl = ref(null);
const body = ref(null);
let cleanup = null;

/** Home: title words rise into place; while scrolling away the banner text drifts up and fades. */
function setup() {
    cleanup?.();
    cleanup = null;
    const hero = root.value;
    if (!props.home || !anim.value || !hero || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const title = titleEl.value;
    if (title && !title.dataset.split) {
        title.dataset.split = '1';
        let i = 0;
        const walk = (node) => {
            for (const child of Array.from(node.childNodes)) {
                if (child.nodeType === Node.TEXT_NODE) {
                    const parts = (child.textContent ?? '').split(/(\s+)/);
                    const frag = document.createDocumentFragment();
                    for (const part of parts) {
                        if (!part) continue;
                        if (/^\s+$/.test(part)) frag.append(document.createTextNode(part));
                        else {
                            const outer = document.createElement('span');
                            outer.className = 'tm-w';
                            const inner = document.createElement('span');
                            inner.style.setProperty('--i', String(i++));
                            inner.textContent = part;
                            outer.append(inner);
                            frag.append(outer);
                        }
                    }
                    child.replaceWith(frag);
                } else if (child.nodeType === Node.ELEMENT_NODE) walk(child);
            }
        };
        walk(title);
        title.classList.add('tm-split');
    }
    const b = body.value;
    if (!b) return;
    let raf = 0;
    let last = -1;
    const onScroll = () => {
        if (raf) return;
        raf = requestAnimationFrame(() => {
            raf = 0;
            const p = Math.min(1, Math.max(0, window.scrollY / Math.max(1, hero.offsetHeight)));
            if (p === last || (p === 1 && last === 1)) return;
            last = p;
            b.style.transform = `translate3d(0, ${Math.round(p * 90)}px, 0)`;
            b.style.opacity = p === 0 ? '' : String(Math.max(0, 1 - p * 1.3).toFixed(2));
        });
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    cleanup = () => {
        cancelAnimationFrame(raf);
        window.removeEventListener('scroll', onScroll);
    };
}
onMounted(setup);
watch(() => [anim.value, props.home, htmlTitle.value], () => requestAnimationFrame(setup));
onBeforeUnmount(() => cleanup?.());

function scrollToMain() {
    document.getElementById('main')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}
</script>

<template>
    <header
        ref="root"
        data-tm-hero
        :data-home="home || undefined"
        :data-compact="!heading || compact || undefined"
        class="relative bg-[#6753e9] bg-cover text-white"
        :style="bgStyle"
    >
        <video v-if="s.video" :src="media(s.video)" autoplay muted loop playsinline aria-hidden="true" class="absolute inset-0 size-full object-cover" />
        <div aria-hidden="true" class="tm-hero-ov absolute inset-0" :style="{ backgroundColor: ov[0], opacity: Number(ov[1] ?? 0.6) }" />
        <div class="relative">
            <WpNav />
            <div v-if="heading && !compact" ref="body" class="tm-hero-body mx-auto max-w-[1232px] px-5 pt-[50px] pb-[60px] text-center md:pt-[130px] md:pb-[30px]">
                <p
                    v-if="home && fresh && theme.heroEyebrow"
                    class="tm-eyebrow mb-5 flex items-center justify-center gap-4 px-2 text-center text-[11px] tracking-[0.3em] text-white/80 uppercase sm:text-[13px]"
                >
                    <span aria-hidden="true" class="hidden h-px w-10 shrink-0 bg-[var(--tm-acc)] sm:block" />
                    {{ theme.heroEyebrow }}
                    <span aria-hidden="true" class="hidden h-px w-10 shrink-0 bg-[var(--tm-acc)] sm:block" />
                </p>
                <h1
                    v-if="htmlTitle"
                    ref="titleEl"
                    :key="htmlTitle"
                    data-tm-hero-title
                    class="wp-inline font-[family-name:var(--wp-yeseva)] leading-[1.26] [overflow-wrap:anywhere]"
                    :style="{ fontFamily: wpFont(ts.fontFamily), fontSize: fluid(ts.fontSize ?? '60.8px', 0.66), color: ts.color, fontWeight: ts.fontWeight, textTransform: ts.textTransform, letterSpacing: ts.letterSpacing }"
                    v-html="wpHtml(htmlTitle)"
                />
                <h1
                    v-else
                    ref="titleEl"
                    data-tm-hero-title
                    class="wp-inline font-[family-name:var(--wp-yeseva)] leading-[1.26] [overflow-wrap:anywhere]"
                    :style="{ fontFamily: wpFont(ts.fontFamily), fontSize: fluid(ts.fontSize ?? '60.8px', 0.66), color: ts.color, fontWeight: ts.fontWeight, textTransform: ts.textTransform, letterSpacing: ts.letterSpacing }"
                >
                    {{ heading }}
                </h1>
                <div data-tm-hero-intro :hidden="!hasIntro" class="mx-auto mt-4 max-w-2xl text-[15px] leading-relaxed text-white/85 sm:text-base">
                    <slot v-if="$slots.default" />
                    <div v-else-if="introHtml" class="wp-inline wp-hero-intro" v-html="introHtml" />
                </div>
                <template v-if="home && fresh">
                    <div v-if="theme.cta1Label || theme.cta2Label" class="tm-hero-ctas mt-9 flex flex-wrap items-center justify-center gap-3">
                        <WpLink v-if="theme.cta1Label" :href="wpHref(theme.cta1Href)" raw class="tm-btn group/b">
                            {{ theme.cta1Label }}
                            <ArrowRight class="size-4 transition-transform group-hover/b:translate-x-1" />
                        </WpLink>
                        <WpLink v-if="theme.cta2Label" :href="wpHref(theme.cta2Href)" raw class="tm-btn tm-btn-ghost">{{ theme.cta2Label }}</WpLink>
                    </div>
                    <a
                        href="#main"
                        aria-label="Scroll to the content"
                        class="tm-scroll-cue absolute bottom-7 left-1/2 hidden -translate-x-1/2 flex-col items-center gap-2.5 md:flex"
                        @click.prevent="scrollToMain"
                    >
                        <span aria-hidden="true" class="tm-mouse"><span /></span>
                        <span class="tm-scroll-label">Scroll</span>
                    </a>
                </template>
            </div>
            <div v-else class="h-3" />
        </div>
    </header>
</template>
