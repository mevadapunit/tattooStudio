<script setup>
import { ref } from 'vue';
import { FileX } from 'lucide-vue-next';

/** Drawn agreement signature (dark ink, so always on a white tile) or a "missing" note. */
defineProps({ file: { type: Object, required: true }, alt: { type: String, default: 'Signature' } });
const broken = ref(false);
</script>

<template>
    <span v-if="file.missing || broken" class="inline-flex items-center gap-2 rounded-lg border border-dashed border-warning/40 bg-warning-soft/40 px-3 py-2 text-xs font-medium text-warning">
        <FileX class="size-4 shrink-0" /> Signature file missing
    </span>
    <img v-else :src="file.url" :alt="alt" class="rounded-lg border bg-white object-contain p-2" @error="broken = true" />
</template>
