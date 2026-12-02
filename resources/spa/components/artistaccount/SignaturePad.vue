<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Eraser, PenLine, Undo2 } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

/**
 * Drawn-signature canvas (tattoome-next components/people/signature-pad.tsx): pointer events for
 * mouse, pen and touch, DPR-aware, strokes kept in CSS pixels so it redraws crisply on resize and
 * re-inks when the theme flips. Undo / Clear built in. `toDataURL()` exports a trimmed PNG in dark
 * ink on a transparent background (the PDF is printed on white), or null when empty.
 */
const props = defineProps({ invalid: Boolean, height: { type: Number, default: 190 } });
const emit = defineEmits(['change']);

const EXPORT_INK = 'rgb(17, 17, 17)';
const wrap = ref(null);
const canvas = ref(null);
const count = ref(0);
let strokes = [];
let drawing = null;
let ro = null;
let mo = null;

function drawStroke(ctx, s, base) {
    if (!s.length) return;
    if (s.length === 1) {
        ctx.beginPath();
        ctx.arc(s[0].x, s[0].y, base * 0.6, 0, Math.PI * 2);
        ctx.fill();
        return;
    }
    for (let i = 1; i < s.length; i++) {
        const p0 = s[i - 1];
        const p1 = s[i];
        const prev = i > 1 ? s[i - 2] : p0;
        ctx.lineWidth = base * (0.7 + 0.6 * ((p0.p + p1.p) / 2));
        ctx.beginPath();
        ctx.moveTo((prev.x + p0.x) / 2, (prev.y + p0.y) / 2);
        ctx.quadraticCurveTo(p0.x, p0.y, (p0.x + p1.x) / 2, (p0.y + p1.y) / 2);
        ctx.stroke();
    }
    const last = s[s.length - 1];
    const before = s[s.length - 2];
    ctx.beginPath();
    ctx.moveTo((before.x + last.x) / 2, (before.y + last.y) / 2);
    ctx.lineTo(last.x, last.y);
    ctx.stroke();
}

function redraw() {
    const c = canvas.value;
    if (!c) return;
    const ctx = c.getContext('2d');
    const dpr = window.devicePixelRatio || 1;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, c.width, c.height);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = ctx.fillStyle = wrap.value ? getComputedStyle(wrap.value).color : EXPORT_INK;
    for (const s of strokes) drawStroke(ctx, s, 2.2);
    if (drawing) drawStroke(ctx, drawing, 2.2);
}

function resize() {
    const c = canvas.value;
    const w = wrap.value;
    if (!c || !w) return;
    const dpr = window.devicePixelRatio || 1;
    const width = w.getBoundingClientRect().width;
    c.width = Math.round(width * dpr);
    c.height = Math.round(props.height * dpr);
    c.style.width = `${width}px`;
    c.style.height = `${props.height}px`;
    redraw();
}

function commit() {
    count.value = strokes.length;
    emit('change', strokes.length);
}

const point = (e) => {
    const r = canvas.value.getBoundingClientRect();
    return { x: e.clientX - r.left, y: e.clientY - r.top, p: e.pointerType === 'pen' && e.pressure > 0 ? e.pressure : 0.5 };
};

function down(e) {
    if (e.button !== 0 && e.pointerType === 'mouse') return;
    e.currentTarget.setPointerCapture(e.pointerId);
    drawing = [point(e)];
    redraw();
}
function move(e) {
    if (!drawing) return;
    const events = typeof e.getCoalescedEvents === 'function' ? e.getCoalescedEvents() : [];
    if (events.length) events.forEach((ev) => drawing.push(point(ev)));
    else drawing.push(point(e));
    redraw();
}
function up() {
    if (!drawing) return;
    strokes = [...strokes, drawing];
    drawing = null;
    redraw();
    commit();
}
function cancel() {
    drawing = null;
    redraw();
}

function undo() {
    strokes = strokes.slice(0, -1);
    redraw();
    commit();
}
function clear() {
    strokes = [];
    redraw();
    commit();
}

function toDataURL() {
    const all = strokes.flat();
    if (!all.length) return null;
    const pad = 12;
    const minX = Math.max(0, Math.min(...all.map((p) => p.x)) - pad);
    const minY = Math.max(0, Math.min(...all.map((p) => p.y)) - pad);
    const maxX = Math.max(...all.map((p) => p.x)) + pad;
    const maxY = Math.max(...all.map((p) => p.y)) + pad;
    const scale = 2;
    const out = document.createElement('canvas');
    out.width = Math.max(1, Math.round((maxX - minX) * scale));
    out.height = Math.max(1, Math.round((maxY - minY) * scale));
    const ctx = out.getContext('2d');
    ctx.setTransform(scale, 0, 0, scale, -minX * scale, -minY * scale);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = ctx.fillStyle = EXPORT_INK;
    for (const s of strokes) drawStroke(ctx, s, 2.2);
    return out.toDataURL('image/png');
}

defineExpose({ isEmpty: () => strokes.length === 0, clear, toDataURL });

onMounted(() => {
    resize();
    ro = new ResizeObserver(resize);
    ro.observe(wrap.value);
    mo = new MutationObserver(redraw);
    mo.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme'] });
});
onBeforeUnmount(() => {
    ro?.disconnect();
    mo?.disconnect();
});
</script>

<template>
    <div class="space-y-2">
        <div
            ref="wrap"
            :class="[
                'relative overflow-hidden rounded-xl border bg-card text-foreground shadow-xs transition-[border-color,box-shadow]',
                'focus-within:border-primary focus-within:ring-[3px] focus-within:ring-primary/15',
                invalid && 'border-danger ring-[3px] ring-danger/15',
            ]"
        >
            <canvas
                ref="canvas"
                role="img"
                aria-label="Signature pad. Draw your signature with a mouse, pen or finger."
                tabindex="0"
                class="block cursor-crosshair touch-none select-none outline-none"
                @pointerdown="down"
                @pointermove="move"
                @pointerup="up"
                @pointercancel="cancel"
            />
            <div v-if="count === 0" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-1 text-muted-foreground/70">
                <PenLine class="size-5" />
                <span class="text-sm font-medium">Sign here</span>
            </div>
            <div class="pointer-events-none absolute inset-x-6 bottom-9 border-b border-dashed border-border" aria-hidden="true" />
        </div>
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs text-muted-foreground">Use your mouse, a stylus or your finger.</p>
            <div class="flex gap-1.5">
                <Button variant="ghost" size="xs" :disabled="!count" @click="undo"><Undo2 /> Undo</Button>
                <Button variant="ghost" size="xs" :disabled="!count" @click="clear"><Eraser /> Clear</Button>
            </div>
        </div>
    </div>
</template>
