<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import { cn } from '@/lib/utils';
import { FONT_FAMILY } from '@/lib/site/fonts';
import { site } from '@/lib/site/store';
import ScrollButtons from './ScrollButtons.vue';
import './fonts.css';

// The frame of every public page (components/wp/theme-frame.tsx): the theme's fonts and design colours,
// and the scroll effects (content fading in, parallax banners). Visitors who ask for less motion get none.
const props = defineProps({ class: { type: String, default: '' }, preview: Boolean });
const route = useRoute();
const isPreview = computed(() => props.preview || !!route.meta.sitePreview);

const BODY_VARS = ['--wp-josefin', '--wp-mulish', '--wp-opensans', '--wp-roboto', '--wp-poppins', '--wp-urbanist'];
const ONLY_WEIGHT = { Ahganirya: '400', 'Biqaby Goku': '400', 'Riday Parcia': '400', 'Scribe Tales': '400', Obituary: '400', Bayone: '400', 'Alter Bridge': '400', 'Berkahi Blackletter': '700', 'DM Serif Display': '400', Chomsky: '400', Killigrew: '400', 'Killigrew Stacatto': '400', UnifrakturCook: '700', Italiana: '400', 'Pirata One': '400', UnifrakturMaguntia: '400', 'Yeseva One': '400', 'Abril Fatface': '400', 'Carter One': '400', 'Mrs Saint Delafield': '400', 'Great Vibes': '400' };
const SCRIPTS = ['Mrs Saint Delafield', 'Great Vibes'];
const ORIGINAL_FONTS = { titleFont: 'Yeseva One', bannerFont: 'Yeseva One', headingFont: 'Yeseva One', bodyFont: 'Josefin Sans', uiFont: 'Mulish', accentFont: 'Yeseva One' };

function themeVars(saved) {
    const theme = saved.preset === 'original' ? { ...saved, ...ORIGINAL_FONTS } : saved;
    const f = (name, fallback) => FONT_FAMILY[name] ?? FONT_FAMILY[fallback];
    const title = f(theme.titleFont, 'Fraunces');
    const vars = {
        '--wp-logo': title,
        '--tm-title': title,
        '--tm-banner': f(theme.bannerFont, theme.titleFont),
        '--tm-banner-w': theme.bannerFont === 'Grenze Gotisch' || theme.bannerFont === 'Playfair Display' ? '600' : '400',
        '--tm-head': f(theme.headingFont, 'Fraunces'),
        '--tm-body': f(theme.bodyFont, 'Manrope'),
        '--tm-ui': f(theme.uiFont, 'Manrope'),
        '--tm-accent': f(theme.accentFont, 'Fraunces'),
        '--tm-accent-size': SCRIPTS.includes(theme.accentFont) ? '1.3em' : '1em',
        '--tm-accent-style': theme.accentFont === 'Fraunces' || theme.accentFont === 'Cormorant Garamond' ? 'italic' : 'normal',
        '--tm-title-w': ONLY_WEIGHT[theme.titleFont] ?? (theme.titleFont === 'Fraunces' ? '500' : '700'),
        '--tm-head-w': ONLY_WEIGHT[theme.headingFont] ?? (theme.headingFont === 'Fraunces' ? '500' : '600'),
        '--tm-head-ls': theme.headingFont === 'Cinzel' ? '0.02em' : theme.headingFont === 'Berkahi Blackletter' ? '0em' : '-0.01em',
        '--tm-head-ws': theme.headingFont === 'Berkahi Blackletter' ? '0.28em' : 'normal',
    };
    for (const v of BODY_VARS) vars[v] = vars['--tm-body'];
    return vars;
}

const DESIGN_VARS = {
    noir: { '--tm-bg': '#0d0d0d', '--tm-surface': '#181818', '--tm-surface-2': '#222222', '--tm-fg': '#f4f4f4', '--tm-muted': 'rgba(240,240,240,.68)', '--tm-line': 'rgba(255,255,255,.11)', '--tm-acc': '#c9a24b', '--tm-acc-fg': '#0d0d0d', '--tm-g1': '#0d0d0d', '--tm-g2': '#2b2b2b' },
    bone: { '--tm-bg': '#f2ece2', '--tm-surface': '#faf7f1', '--tm-surface-2': '#e9e1d3', '--tm-fg': '#181513', '--tm-muted': 'rgba(24,21,19,.7)', '--tm-line': 'rgba(24,21,19,.13)', '--tm-acc': '#9e2a2b', '--tm-acc-fg': '#ffffff', '--tm-g1': '#f4efe6', '--tm-g2': '#e4d9c8' },
};
function onAccent(hex) {
    const m = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(hex);
    if (!m) return null;
    const hh = m[1].length === 3 ? m[1].replace(/./g, '$&$&') : m[1];
    const [r, g, b] = [0, 2, 4].map((i) => parseInt(hh.slice(i, i + 2), 16));
    return 0.299 * r + 0.587 * g + 0.114 * b > 150 ? '#0c0b0a' : '#ffffff';
}
function designVars(theme) {
    if (theme.design === 'classic') return {};
    const v = { ...DESIGN_VARS[theme.design] };
    if (theme.gradientFrom) v['--tm-g1'] = theme.gradientFrom;
    if (theme.gradientTo) v['--tm-g2'] = theme.gradientTo;
    if (theme.accentColor) {
        v['--tm-acc'] = theme.accentColor;
        v['--tm-acc-fg'] = onAccent(theme.accentColor) ?? v['--tm-acc-fg'];
    }
    return v;
}

const t = computed(() => site.chrome.theme);
const fresh = computed(() => t.value.design !== 'classic');
const cls = computed(() =>
    cn(
        'tm-frame tm-fonts',
        props.class,
        fresh.value && 'tm-fresh',
        fresh.value && `tm-${t.value.design}`,
        fresh.value && t.value.sectionGradient && 'tm-grad',
        t.value.design === 'noir' && 'dark',
        'tm-themed',
        t.value.animations && 'tm-anim',
        t.value.parallax && 'tm-parallax',
        t.value.finish !== 'none' && 'tm-matte',
        t.value.finish === 'paper' && 'tm-paper',
    ),
);
const style = computed(() => ({
    ...themeVars(t.value),
    ...designVars(t.value),
    '--tm-grain': String(t.value.grain * 0.022),
    '--tm-grain-img': `url("/spa/site/grain-${t.value.grain}.png")`,
}));

/* Content blocks below the fold fade in as they scroll into view (columns one after another). */
let stop = null;
function startReveal() {
    stop?.();
    stop = null;
    if (!t.value.animations || isPreview.value || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const io = new IntersectionObserver(
        (entries) => {
            for (const e of entries) {
                if (!e.isIntersecting) continue;
                e.target.classList.add('tm-in');
                io.unobserve(e.target);
            }
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.01 },
    );
    const prep = (el, delay = 0) => {
        if (el.dataset.rvDone) return;
        el.dataset.rvDone = '1';
        if (el.getBoundingClientRect().top < window.innerHeight * 0.92) return;
        if (delay) el.style.setProperty('--rv-d', `${delay}ms`);
        el.classList.add('tm-rv');
        io.observe(el);
    };
    const scan = () => {
        const main = document.getElementById('main');
        if (!main) return;
        for (const section of main.querySelectorAll('section')) {
            const fx = section.dataset.fx;
            if (fx === 'none' || fx === 'slides' || section.closest('[data-fx=slides]')) continue;
            if (fx && fx !== 'auto') section.dataset.anim = fx;
            const inner = Array.from(section.children).find((c) => !c.hasAttribute('aria-hidden'));
            for (const el of Array.from(inner?.children ?? [])) {
                if (el.dataset.row !== undefined) {
                    Array.from(el.querySelectorAll(':scope > [data-col], :scope > .contents > [data-col]')).forEach((col, i) => prep(col, Math.min(i, 4) * 110));
                } else if (el.tagName !== 'SECTION') prep(el);
            }
        }
    };
    let raf = requestAnimationFrame(scan);
    const mo = new MutationObserver(() => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(scan);
    });
    const main = document.getElementById('main')?.parentElement ?? document.body;
    mo.observe(main, { childList: true, subtree: true });
    stop = () => {
        cancelAnimationFrame(raf);
        mo.disconnect();
        io.disconnect();
        document.querySelectorAll('.tm-rv:not(.tm-in)').forEach((el) => el.classList.add('tm-in'));
    };
}
onMounted(() => nextTick(startReveal));
watch(() => [route.path, t.value.animations], () => nextTick(startReveal));
onBeforeUnmount(() => stop?.());
</script>

<template>
    <div :class="cls" :data-anim="t.animStyle" :style="style">
        <slot />
        <ScrollButtons v-if="!isPreview" />
    </div>
</template>
