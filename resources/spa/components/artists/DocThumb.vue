<script setup>
import { ref } from 'vue';
import { FileX, ImageOff } from 'lucide-vue-next';

/** Small preview of an artist document (licence / BBP): PDF badge, image, or a "missing" tile. file: { url, isPdf, missing } */
defineProps({ file: { type: Object, required: true } });
const broken = ref(false);
</script>

<template>
    <span v-if="file.missing || broken" class="grid shrink-0 place-items-center rounded-lg bg-warning-soft text-warning" aria-label="File missing">
        <FileX v-if="file.missing" class="size-5" />
        <ImageOff v-else class="size-5" />
    </span>
    <span v-else-if="file.isPdf" class="grid shrink-0 place-items-center rounded-lg bg-danger-soft text-xs font-bold text-danger">PDF</span>
    <img v-else :src="file.url" alt="" class="shrink-0 rounded-lg object-cover" @error="broken = true" />
</template>
