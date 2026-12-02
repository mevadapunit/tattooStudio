<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Loader2 } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { MSG } from '@/lib/site/store';

// The live preview (components/admin/site-pages/preview-frame.tsx): the real website page in an iframe at
// desktop / tablet / phone width, scaled to fit. Every edit is posted to it (same origin only).
const DEVICES = { desktop: { w: 1366, label: 'Desktop · 1366px' }, tablet: { w: 820, label: 'Tablet · 820px' }, phone: { w: 390, label: 'Phone · 390px' } };
const props = defineProps({
    src: { type: String, required: true },
    device: { type: String, default: 'desktop' },
    type: { type: String, required: true },
    payload: { type: [Object, Array], default: null },
    selected: { type: String, default: null },
    reloadKey: { type: Number, default: 0 },
});
const emit = defineEmits(['select', 'hover', 'insert']);
const box = ref(null);
const frame = ref(null);
const size = ref({ w: 0, h: 0 });
const frameKey = computed(() => `${props.src}-${props.reloadKey}`);
const readyFor = ref(null);
const ready = computed(() => readyFor.value === frameKey.value);
const post = (msg) => frame.value?.contentWindow?.postMessage(JSON.parse(JSON.stringify(msg)), window.location.origin);

let ro = null;
const read = () => {
    const el = box.value;
    if (!el) return;
    const r = el.getBoundingClientRect();
    if (Math.abs(size.value.w - r.width) >= 0.5 || Math.abs(size.value.h - r.height) >= 0.5) size.value = { w: r.width, h: r.height };
};
function onMsg(e) {
    if (e.origin !== window.location.origin || e.source !== frame.value?.contentWindow) return;
    const d = e.data ?? {};
    if (d.type === MSG.ready) {
        readyFor.value = frameKey.value;
        post({ type: props.type, payload: props.payload });
        if (props.selected) post({ type: MSG.select, addr: props.selected, scroll: true });
    } else if (d.type === MSG.select && d.addr) emit('select', d.addr);
    else if (d.type === MSG.hover) emit('hover', d.addr ?? null);
    else if (d.type === MSG.insert && Number.isInteger(d.index) && d.index >= 0) emit('insert', d.index);
}
onMounted(() => {
    read();
    ro = new ResizeObserver(read);
    if (box.value) ro.observe(box.value);
    window.addEventListener('resize', read);
    window.addEventListener('message', onMsg);
});
onBeforeUnmount(() => {
    ro?.disconnect();
    window.removeEventListener('resize', read);
    window.removeEventListener('message', onMsg);
});
let raf = 0;
watch(
    () => props.payload,
    () => {
        if (!ready.value) return;
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => post({ type: props.type, payload: props.payload }));
    },
    { deep: true },
);
watch(
    () => props.selected,
    (addr) => ready.value && post({ type: MSG.select, addr: addr ?? null, scroll: true }),
);

const dw = computed(() => DEVICES[props.device].w);
const framed = computed(() => props.device !== 'desktop');
const pad = computed(() => (framed.value ? 32 : 0));
const scale = computed(() => (size.value.w ? Math.min(1, (size.value.w - pad.value) / (dw.value + (framed.value ? 16 : 0))) : 1));
const innerH = computed(() => Math.max(320, (size.value.h - pad.value) / scale.value - (framed.value ? 16 : 0)));
</script>

<template>
    <div ref="box" :class="cn('absolute inset-0 overflow-hidden', size.w && (framed ? 'bg-[radial-gradient(circle_at_50%_0%,rgb(0_0_0/0.06),transparent_60%)] p-4' : 'bg-muted/40'))">
        <template v-if="size.w">
            <div class="mx-auto origin-top" :style="{ width: `${(dw + (framed ? 16 : 0)) * scale}px`, height: `${(innerH + (framed ? 16 : 0)) * scale}px` }">
                <div
                    :class="cn('origin-top-left', framed && 'rounded-[28px] border-[8px] border-neutral-900 bg-neutral-900 shadow-2xl')"
                    :style="{ width: `${dw + (framed ? 16 : 0)}px`, height: `${innerH + (framed ? 16 : 0)}px`, transform: `scale(${scale})` }"
                >
                    <iframe :key="frameKey" ref="frame" :src="src" title="Live page preview" :class="cn('block border-0 bg-white', framed && 'rounded-[20px]')" :style="{ width: `${dw}px`, height: `${innerH}px` }" />
                </div>
            </div>
            <div v-if="!ready" class="pointer-events-none absolute inset-0 grid place-items-center">
                <span class="inline-flex items-center gap-2 rounded-full bg-background/90 px-3 py-1.5 text-xs text-muted-foreground shadow"><Loader2 class="size-3.5 animate-spin" /> Loading preview…</span>
            </div>
            <span class="tabular pointer-events-none absolute right-2 bottom-2 rounded bg-background/80 px-1.5 py-0.5 text-[10px] text-muted-foreground">{{ DEVICES[device].label }} · {{ Math.round(scale * 100) }}%</span>
        </template>
    </div>
</template>
