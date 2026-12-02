<script setup>
import { computed } from 'vue';
import { wpHtml } from '@/lib/site/links';

/** A text from Admin › Site pages › Page text (may hold simple HTML); `data-tm-field` lets the live preview swap it. */
const props = defineProps({ k: { type: String, required: true }, html: { type: String, default: '' }, as: { type: String, default: 'div' } });
const inner = computed(() => wpHtml(['p', 'span', 'h2', 'h3'].includes(props.as) ? String(props.html ?? '').replace(/^<p>([\s\S]*)<\/p>$/, '$1') : String(props.html ?? '')));
</script>

<template>
    <component :is="as" :data-tm-field="k" v-html="inner" />
</template>
