<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Eraser, PenLine } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

/** Canvas signature (mouse, touch, stylus). v-model: PNG data URL, or '' when empty. */
const model = defineModel({ type: String, default: '' });
defineProps({ invalid: Boolean });

const canvas = ref(null);
let ctx = null;
let drawing = false;
let last = null;

function setup() {
    const c = canvas.value;
    if (!c) return;
    const ratio = window.devicePixelRatio || 1;
    const rect = c.getBoundingClientRect();
    c.width = rect.width * ratio;
    c.height = rect.height * ratio;
    ctx = c.getContext('2d');
    ctx.scale(ratio, ratio);
    ctx.lineWidth = 2.2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#111';
    model.value = '';
}
const pos = (e) => {
    const r = canvas.value.getBoundingClientRect();
    return { x: e.clientX - r.left, y: e.clientY - r.top };
};
function down(e) {
    e.preventDefault();
    canvas.value.setPointerCapture?.(e.pointerId);
    drawing = true;
    last = pos(e);
}
function move(e) {
    if (!drawing) return;
    const p = pos(e);
    ctx.beginPath();
    ctx.moveTo(last.x, last.y);
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    last = p;
}
function up() {
    if (!drawing) return;
    drawing = false;
    model.value = canvas.value.toDataURL('image/png');
}
function clear() {
    const c = canvas.value;
    ctx.clearRect(0, 0, c.width, c.height);
    model.value = '';
}
onMounted(() => {
    setup();
    window.addEventListener('resize', setup);
});
onBeforeUnmount(() => window.removeEventListener('resize', setup));
</script>

<template>
    <div class="space-y-2">
        <div :class="['relative overflow-hidden rounded-xl border-2 border-dashed bg-white transition-colors', invalid ? 'border-danger' : model ? 'border-solid border-primary/40' : 'border-input']">
            <canvas
                ref="canvas"
                class="block h-44 w-full cursor-crosshair touch-none"
                aria-label="Signature pad"
                @pointerdown="down"
                @pointermove="move"
                @pointerup="up"
                @pointerleave="up"
                @pointercancel="up"
            />
            <span v-if="!model" class="pointer-events-none absolute inset-0 flex items-center justify-center gap-2 text-sm text-zinc-400">
                <PenLine class="size-4" /> Sign here with your finger or mouse
            </span>
            <span class="pointer-events-none absolute inset-x-6 bottom-8 border-b border-zinc-300" />
        </div>
        <div class="flex justify-end">
            <Button variant="ghost" size="sm" :disabled="!model" @click="clear"><Eraser /> Clear signature</Button>
        </div>
    </div>
</template>
