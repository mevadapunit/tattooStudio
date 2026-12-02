<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { isExternal, isRouterLink, wpHref } from '@/lib/site/links';

/** A link from the imported pages: internal ones use the router, the rest open as plain links. */
const props = defineProps({ href: { type: String, default: '' }, target: { type: String, default: undefined }, raw: Boolean });
const h = computed(() => (props.raw ? props.href || '#' : wpHref(props.href)));
const router = computed(() => isRouterLink(h.value, props.target));
const ext = computed(() => isExternal(h.value));
</script>

<template>
    <RouterLink v-if="router" :to="h"><slot /></RouterLink>
    <a v-else :href="h" :target="target ?? (ext ? '_blank' : undefined)" :rel="ext ? 'noopener noreferrer' : undefined"><slot /></a>
</template>
