<script setup>
import { computed } from 'vue';
import { Clock, Globe, Mail, MessageCircle } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { WP_SVG } from '@/lib/site/chrome';

/** Built-in icon by name: the original theme's SVGs where it had them, line icons otherwise. */
const props = defineProps({ name: { type: String, required: true }, class: { type: String, default: '' } });
const svg = computed(() => {
    const n = props.name;
    if (n === 'user' || n === 'profile') return WP_SVG.profile;
    return WP_SVG[n] ?? null;
});
const Icon = computed(() => ({ clock: Clock, globe: Globe, website: Globe, whatsapp: MessageCircle, email: Mail })[props.name] ?? null);
</script>

<template>
    <span v-if="svg" aria-hidden="true" :class="cn('wp-ico block shrink-0 fill-current', props.class)" v-html="svg" />
    <component :is="Icon" v-else-if="Icon" aria-hidden="true" :class="cn('shrink-0', props.class)" :stroke-width="2.2" />
</template>
