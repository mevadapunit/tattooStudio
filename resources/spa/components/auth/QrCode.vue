<script setup>
import { computed } from 'vue';
import { qrPath } from '@/lib/auth/qr';

/** QR code drawn in the browser (nothing is sent to a third-party QR service). */
const props = defineProps({ value: { type: String, required: true }, size: { type: Number, default: 240 }, label: { type: String, required: true } });
const qr = computed(() => qrPath(props.value, 1));
</script>

<template>
    <svg role="img" :aria-label="label" :width="size" :height="size" :viewBox="`0 0 ${qr.size} ${qr.size}`" shape-rendering="crispEdges" class="rounded-2xl border bg-white p-2">
        <path :d="qr.d" fill="#000" />
    </svg>
</template>
