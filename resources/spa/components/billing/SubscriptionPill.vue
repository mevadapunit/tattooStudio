<script setup>
import Badge from '@/components/ui/Badge.vue';

/** Status pill: Active · Trial · Limited Access · Processing · Past due · Verification required … */
defineProps({ pill: { type: Object, default: null } });
</script>

<template>
    <Badge v-if="!pill">No plan</Badge>
    <Badge v-else :tone="pill.tone" dot :class="pill.key === 'processing' && '[&>span:first-child]:animate-pulse'">{{ pill.label }}</Badge>
</template>
