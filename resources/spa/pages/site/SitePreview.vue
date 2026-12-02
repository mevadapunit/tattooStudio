<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { MSG, site } from '@/lib/site/store';
import WpPageView from '@/components/site/WpPageView.vue';

// Admin › Site pages live preview (app/(wp)/site-preview/preview-canvas.tsx): inside the editor's iframe,
// renders the page draft it receives (never anything else) and reports clicks / hovers on blocks so the
// editor can select them. Links and forms don't navigate.
const SAMPLE = {
    title: 'Page title',
    hero: { title: 'Page title', intro: '<p>This is a sample page to preview the header and footer.</p>' },
    blocks: [
        {
            t: 'section',
            boxed: true,
            s: { paddingTop: '50px', paddingBottom: '50px' },
            c: [
                { t: 'h', l: 2, html: 'Page content', s: { textAlign: 'center' } },
                { t: 'p', html: 'Your page content appears here. Scroll down to see the footer.', s: { textAlign: 'center' } },
                { t: 'space', h: 500 },
            ],
        },
    ],
};
const LABEL = { section: 'Section', row: 'Columns', col: 'Column', h: 'Heading', p: 'Paragraph', rich: 'Text', list: 'List', img: 'Image', buttons: 'Buttons', video: 'Video', embed: 'Embed', hr: 'Divider', space: 'Spacer', faq: 'FAQ', gallery: 'Gallery', carousel: 'Carousel', posts: 'Post cards', iconlist: 'Icon list', table: 'Table', code: 'Code', icon: 'Icon', widget: 'Form' };

const data = ref(null);
const rev = ref(0);
const selected = ref(null);
const hover = ref(null);
const boxes = ref({ sel: null, hov: null, hidden: [] });
const renderError = ref(null);
let scrollTo = false;
const post = (msg) => window.parent !== window && window.parent.postMessage(msg, window.location.origin);
const find = (addr) => document.querySelector(`[data-bp="${CSS.escape(addr)}"]`);
function boxOf(el) {
    const r = document.createRange();
    r.selectNodeContents(el);
    const b = r.getBoundingClientRect();
    if (!b.width && !b.height) return null;
    return { top: b.top + window.scrollY, left: b.left + window.scrollX, width: b.width, height: b.height, label: LABEL[el.dataset.bt ?? ''] ?? '' };
}
function measure() {
    const s = selected.value ? find(selected.value) : null;
    const h = hover.value && hover.value !== selected.value ? find(hover.value) : null;
    const hidden = [];
    document.querySelectorAll('[data-hide]').forEach((el) => {
        const b = boxOf(el);
        const hide = el.dataset.hide;
        if (b && (hide === 'mobile' || hide === 'desktop')) hidden.push({ ...b, hide, addr: el.dataset.bp ?? '' });
    });
    boxes.value = { sel: s ? boxOf(s) : null, hov: h ? boxOf(h) : null, hidden };
}
let raf = 0;
const schedule = () => {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(measure);
};
watch([selected, hover, data, rev], async () => {
    await nextTick();
    if (selected.value && scrollTo) {
        const el = find(selected.value);
        el?.closest('details')?.setAttribute('open', '');
        const b = el && boxOf(el);
        if (b && (b.top < window.scrollY + 40 || b.top + Math.min(b.height, 200) > window.scrollY + window.innerHeight)) window.scrollTo({ top: Math.max(0, b.top - 120), behavior: 'smooth' });
        scrollTo = false;
    }
    schedule();
});
watch(hover, (addr) => post({ type: MSG.hover, addr }));

function onMsg(e) {
    if (e.origin !== window.location.origin || e.source !== window.parent) return;
    const d = e.data ?? {};
    if (d.type === MSG.data && d.payload) {
        if ('part' in d.payload) {
            site.footerBlocks = d.payload.blocks ?? [];
            site.editFooter = true;
            site.forceCustomFooter = true;
            data.value = data.value ?? SAMPLE;
        } else data.value = d.payload;
        renderError.value = null;
        rev.value++;
    }
    if (d.type === MSG.chrome) data.value = data.value ?? SAMPLE;
    if (d.type === MSG.select) {
        scrollTo = !!d.scroll;
        selected.value = d.addr ?? null;
    }
}
function onClick(e) {
    const t = e.target;
    const ins = t.closest('[data-insert-btn]');
    if (ins) {
        e.preventDefault();
        e.stopPropagation();
        post({ type: MSG.insert, index: Number(ins.dataset.insertBtn) });
        return;
    }
    if (t.closest('summary')) return;
    const el = t.closest('[data-bp]');
    if (t.closest('a, button, form, nav') || el) e.preventDefault();
    if (t.closest('header, nav, footer')) e.stopPropagation();
    if (el) {
        e.stopPropagation();
        selected.value = el.dataset.bp;
        post({ type: MSG.select, addr: el.dataset.bp });
    }
}
function onOver(e) {
    const el = e.target.closest?.('[data-bp]');
    const addr = el?.dataset.bp ?? null;
    if (hover.value !== addr) hover.value = addr;
}
const onSubmit = (e) => e.preventDefault();
let ro = null;
onMounted(() => {
    document.title = 'Page preview · TattooMe';
    const robots = document.createElement('meta');
    robots.name = 'robots';
    robots.content = 'noindex, nofollow';
    document.head.appendChild(robots);
    window.addEventListener('message', onMsg);
    document.addEventListener('click', onClick, true);
    document.addEventListener('mouseover', onOver);
    document.addEventListener('submit', onSubmit, true);
    ro = new ResizeObserver(schedule);
    ro.observe(document.body);
    window.addEventListener('resize', schedule);
    post({ type: MSG.ready });
});
onBeforeUnmount(() => {
    window.removeEventListener('message', onMsg);
    document.removeEventListener('click', onClick, true);
    document.removeEventListener('mouseover', onOver);
    document.removeEventListener('submit', onSubmit, true);
    window.removeEventListener('resize', schedule);
    ro?.disconnect();
});
const outline = (b, dashed) => ({
    top: `${b.top - 2}px`,
    left: `${b.left - 2}px`,
    width: `${b.width + 4}px`,
    height: `${b.height + 4}px`,
    outline: `2px ${dashed ? 'dashed' : 'solid'} #2f7cff`,
    background: dashed ? 'rgb(47 124 255 / 0.04)' : 'rgb(47 124 255 / 0.07)',
});
</script>

<template>
    <div v-if="!data" class="grid min-h-[60vh] place-items-center text-sm text-[#888]">Loading preview…</div>
    <template v-else>
        <component :is="'style'">@media (max-width: 767.98px) { [data-hide="mobile"] > * { opacity: .5; } } @media (min-width: 768px) { [data-hide="desktop"] > * { opacity: .5; } }</component>
        <WpPageView :key="rev" :page="data" edit />
        <span
            v-for="b in boxes.hidden"
            :key="b.addr"
            aria-hidden="true"
            class="pointer-events-none absolute z-[61] rounded bg-[#5b6472] px-1.5 py-0.5 font-sans text-[10px] leading-4 font-semibold text-white"
            :style="{ top: `${b.top + 4}px`, left: `${b.left + Math.max(4, b.width - 120)}px` }"
            >{{ b.hide === 'mobile' ? 'Hidden on phones' : 'Hidden on desktop' }}</span
        >
        <div v-if="boxes.hov" aria-hidden="true" class="pointer-events-none absolute z-[60]" :style="outline(boxes.hov, true)" />
        <div v-if="boxes.sel" aria-hidden="true" class="pointer-events-none absolute z-[60]" :style="outline(boxes.sel, false)">
            <span v-if="boxes.sel.label" class="absolute -top-[22px] left-0 rounded-t bg-[#2f7cff] px-1.5 py-0.5 font-sans text-[11px] leading-4 font-semibold text-white">{{ boxes.sel.label }}</span>
        </div>
    </template>
</template>
