<script setup>
import { computed } from 'vue';
import { ExternalLink } from 'lucide-vue-next';

/** External link; long URLs may wrap after a "/" on narrow screens. */
const props = defineProps({ href: { type: String, required: true }, text: { type: String, required: true } });
const parts = computed(() => props.text.split('/'));
</script>

<template>
    <a :href="href" target="_blank" rel="noopener noreferrer" class="font-medium text-primary underline decoration-primary/40 underline-offset-4 [box-decoration-break:clone] hover:decoration-primary">
        <template v-for="(part, i) in parts" :key="i">{{ part }}<template v-if="i < parts.length - 1">/<wbr /></template></template>
        <ExternalLink class="ml-1 inline size-3.5 -translate-y-px" aria-hidden="true" />
    </a>
</template>
