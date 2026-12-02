<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ArrowRight, ArrowUpRight, MapPin, Play, Search } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { wpHtml } from '@/lib/site/links';
import { site } from '@/lib/site/store';
import WpLink from '../WpLink.vue';
import HomeGallery from './HomeGallery.vue';
import SectionHead from './SectionHead.vue';
import { host, listHref, markLight, plain } from './extract';

// Home page of the noir / bone designs (components/wp/home/home-showcase.tsx): the home content in a new
// layout — intro with the film, feature tiles, a sideways gallery, moving rows of pictures, bento link
// cards and a spotlight row. Content reveals as it scrolls into view.
const props = defineProps({ groups: { type: Array, required: true } });
const WRAP = 'mx-auto w-full max-w-[1320px] px-5 lg:px-8';
const siteName = computed(() => site.chrome.header.logoText || 'TattooMe');
const nth = computed(() => props.groups.map((g, i) => props.groups.slice(0, i).filter((x) => x.kind === g.kind).length));
const FEATURE = {
    map: { Icon: MapPin, title: 'Find artists on the map', text: 'See licensed tattoo artists near you on our map locator, compare their work and book in a few clicks.', cta: 'Open the map' },
    search: { Icon: Search, title: 'Search artists & tattoo images', text: 'Search by location, style, placement or subject and explore thousands of tattoos from real artists.', cta: 'Start searching' },
};
const featureOf = (it) => (/locator|map/i.test(it.href ?? it.src) ? FEATURE.map : FEATURE.search);
const kindOf = (g, i) => {
    if (g.kind === 'intro') return 'intro';
    if (g.kind === 'gallery') return nth.value[i] === 0 ? 'pinned' : 'marquee';
    if (g.kind === 'cards') return 'bento';
    return nth.value[i] === 0 && g.items.length <= 2 ? 'features' : 'tiles';
};
const rowsOf = (g) => {
    const items = g.items.filter((i) => i.src).slice(0, 28);
    const half = Math.ceil(items.length / 2);
    return [items.slice(0, half), items.slice(half)].filter((r) => r.length);
};
const titleOf = (g) => (g.title ? plain(g.title) : 'Gallery');
const startsWithVerb = (t) => /^\s*(is|was|helps|connects)\b/i.test(plain(t));

const playing = ref(false);
const video = ref(null);
const playVideo = (el) => el?.play?.();

/* Reveal on scroll ([data-rv] → .is-in). */
const root = ref(null);
let cleanup = null;
onMounted(() => {
    const el = root.value;
    if (!el) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        el.querySelectorAll('[data-rv]').forEach((n) => n.classList.add('is-in'));
        return;
    }
    const io = new IntersectionObserver(
        (entries) => {
            for (const e of entries) {
                if (!e.isIntersecting) continue;
                e.target.classList.add('is-in');
                io.unobserve(e.target);
            }
        },
        { rootMargin: '0px 0px -6% 0px', threshold: 0 },
    );
    const watchAll = () =>
        el.querySelectorAll('[data-rv]:not([data-rv-on])').forEach((n) => {
            n.dataset.rvOn = '1';
            io.observe(n);
        });
    watchAll();
    const mo = new MutationObserver(watchAll);
    mo.observe(el, { childList: true, subtree: true });
    let t = 0;
    const settle = () => {
        window.clearTimeout(t);
        t = window.setTimeout(() => {
            el.querySelectorAll('[data-rv]:not(.is-in)').forEach((n) => {
                if (n.getBoundingClientRect().top < window.innerHeight) n.classList.add('is-in');
            });
        }, 120);
    };
    window.addEventListener('scroll', settle, { passive: true });
    cleanup = () => {
        window.clearTimeout(t);
        window.removeEventListener('scroll', settle);
        mo.disconnect();
        io.disconnect();
    };
});
onBeforeUnmount(() => cleanup?.());
</script>

<template>
    <div ref="root" class="tm-home" data-fx="none">
        <template v-for="(g, i) in groups" :key="i">
            <!-- 01 Intro: the welcome line and the film -->
            <section v-if="kindOf(g, i) === 'intro'" data-fx="none" class="tm-sec">
                <div :class="cn(WRAP, 'grid items-center gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20')">
                    <div>
                        <p data-rv class="tm-kicker mb-6"><span aria-hidden="true" class="tm-kicker-line" /><span>Welcome</span></p>
                        <h2 data-rv style="--d: 60ms" class="tm-h2 tm-h2-xl mb-7">
                            Welcome to <em>{{ siteName }}</em>
                        </h2>
                        <p v-if="g.title" data-rv style="--d: 120ms" class="tm-lead">
                            <template v-if="startsWithVerb(g.title)">{{ siteName }} </template><span v-html="wpHtml(g.title)" />
                        </p>
                    </div>
                    <div data-rv="img" class="tm-film relative">
                        <video
                            ref="video"
                            :src="g.video.src"
                            :poster="g.video.poster"
                            :controls="playing"
                            playsinline
                            preload="metadata"
                            class="block aspect-video w-full object-cover"
                            @pause="playing = false"
                            @play="playing = true"
                        />
                        <button v-if="!playing" type="button" aria-label="Play the video" class="tm-play group/p absolute inset-0 grid place-items-center" @click="playVideo($event.currentTarget.previousElementSibling)">
                            <span
                                class="grid size-20 place-items-center rounded-full bg-[var(--tm-acc)] text-[var(--tm-acc-fg)] shadow-[0_0_0_12px_color-mix(in_srgb,var(--tm-acc)_25%,transparent)] transition-transform duration-500 group-hover/p:scale-110"
                            >
                                <Play class="ml-1 size-7 fill-current" />
                            </span>
                        </button>
                    </div>
                </div>
            </section>

            <HomeGallery v-else-if="kindOf(g, i) === 'pinned'" :g="g" />

            <!-- Two rows of pictures moving in opposite directions -->
            <section v-else-if="kindOf(g, i) === 'marquee'" data-fx="none" class="tm-sec overflow-hidden">
                <div :class="WRAP">
                    <SectionHead label="Collection" :title="g.title" title-as-label>
                        <template v-if="listHref(g.items)" #action>
                            <WpLink :href="listHref(g.items)" class="tm-link-arrow group/v">
                                {{ `All ${titleOf(g).toLowerCase()}` }}
                                <ArrowRight class="size-4 transition-transform group-hover/v:translate-x-1" />
                            </WpLink>
                        </template>
                    </SectionHead>
                </div>
                <div class="space-y-5" data-rv>
                    <div v-for="(row, r) in rowsOf(g)" :key="r" class="tm-rowmarquee">
                        <div :class="cn('tm-rowmarquee-track', r % 2 && 'is-rev')">
                            <template v-for="k in [0, 1]" :key="k">
                                <template v-for="(it, j) in row" :key="`${k}-${j}`">
                                    <WpLink v-if="it.href && !it.popup && !k" :href="it.href" class="tm-mcard">
                                        <img :src="it.src" :alt="it.alt || it.title || ''" loading="lazy" class="tm-lineart absolute inset-0 size-full object-contain" />
                                        <span v-if="it.title" class="tm-mcard-t">{{ it.title }}</span>
                                    </WpLink>
                                    <span v-else class="tm-mcard" :aria-hidden="k ? 'true' : undefined">
                                        <img :src="it.src" :alt="k ? '' : it.alt || it.title || ''" loading="lazy" class="tm-lineart absolute inset-0 size-full object-contain" />
                                        <span v-if="it.title" class="tm-mcard-t">{{ it.title }}</span>
                                    </span>
                                </template>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Bento link cards -->
            <section v-else-if="kindOf(g, i) === 'bento'" data-fx="none" class="tm-sec">
                <div :class="WRAP">
                    <SectionHead
                        :label="nth[i] % 2 === 1 ? 'Community' : 'Discover'"
                        :title="g.title || (nth[i] % 2 === 1 ? 'Join the <em>community</em>' : 'Discover <em>TattooMe</em>')"
                    />
                    <div class="grid gap-5 [grid-auto-flow:dense] md:grid-cols-2 lg:auto-rows-[300px] lg:grid-cols-3">
                        <div
                            v-for="(c, j) in g.items"
                            :key="j"
                            data-rv="img"
                            :style="{ '--d': `${j * 110}ms` }"
                            :class="
                                cn(
                                    'tm-bento min-h-[300px] md:min-h-[340px] lg:min-h-0',
                                    j === 0 && g.items.length === 3 && 'md:col-span-2 lg:row-span-2',
                                    j === 0 && g.items.length === 3 && nth[i] % 2 === 1 && 'lg:col-start-2',
                                )
                            "
                        >
                            <component :is="c.href ? WpLink : 'div'" v-bind="c.href ? { href: c.href, target: c.target } : {}" :class="c.href ? 'group/c block size-full' : 'size-full'">
                                <span class="tm-bento-pic">
                                    <img :src="c.src" :alt="c.alt ?? ''" loading="lazy" class="absolute inset-0 size-full object-cover" @load="markLight($event.currentTarget, $event.currentTarget.closest('.tm-bento'))" />
                                </span>
                                <span aria-hidden="true" class="tm-bento-shade" />
                                <span aria-hidden="true" class="tm-bento-go"><ArrowUpRight class="size-5" /></span>
                                <span :class="cn('tm-bento-t', j === 0 && g.items.length === 3 && 'is-big')">{{ c.title }}</span>
                            </component>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Search tools as feature cards -->
            <section v-else-if="kindOf(g, i) === 'features'" data-fx="none" class="tm-sec">
                <div :class="WRAP">
                    <SectionHead label="Search" :title="g.title" />
                    <div class="grid gap-6 md:grid-cols-2">
                        <div v-for="(it, j) in g.items" :key="j" data-rv :style="{ '--d': `${j * 120}ms` }">
                            <component :is="it.href ? WpLink : 'div'" v-bind="it.href ? { href: it.href, target: it.target } : {}" :class="it.href ? 'tm-feature group/f' : 'tm-feature'">
                                <span v-if="it.src" class="tm-feature-pic"><img :src="it.src" :alt="it.alt || featureOf(it).title" loading="lazy" class="h-auto w-full" /></span>
                                <span v-else class="tm-feature-ico"><component :is="featureOf(it).Icon" class="size-7" :stroke-width="1.6" /></span>
                                <span v-if="!it.src" class="tm-feature-t">{{ featureOf(it).title }}</span>
                                <span class="tm-feature-p">{{ featureOf(it).text }}</span>
                                <span class="tm-feature-cta">
                                    {{ featureOf(it).cta }}
                                    <ArrowRight class="size-4 transition-transform group-hover/f:translate-x-1" />
                                </span>
                                <span aria-hidden="true" class="tm-feature-glow" />
                            </component>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Picture tiles (spotlight) -->
            <section v-else data-fx="none" class="tm-sec">
                <div :class="WRAP">
                    <SectionHead label="Spotlight" :title="g.title" />
                    <div :class="cn('grid gap-6', Math.min(g.items.length, 3) === 2 ? 'md:grid-cols-2' : Math.min(g.items.length, 3) === 3 ? 'sm:grid-cols-2 lg:grid-cols-3' : '')">
                        <div v-for="(it, j) in g.items" :key="j" data-rv :style="{ '--d': `${j * 110}ms` }">
                            <component :is="it.href ? WpLink : 'div'" v-bind="it.href ? { href: it.href, target: it.target } : {}" :class="it.href ? 'tm-shelf group/t' : 'tm-shelf'">
                                <span class="tm-shelf-pic"><img :src="it.src" :alt="it.alt ?? ''" loading="lazy" class="absolute inset-0 size-full object-cover" /></span>
                                <span class="tm-shelf-cap">
                                    <span>{{ host(it.href) ?? 'View' }}</span>
                                    <ArrowUpRight class="size-4 transition-transform group-hover/t:translate-x-0.5 group-hover/t:-translate-y-0.5" />
                                </span>
                            </component>
                        </div>
                    </div>
                </div>
            </section>
        </template>
    </div>
</template>
