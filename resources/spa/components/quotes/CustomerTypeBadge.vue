<script setup>
import Badge from '@/components/ui/Badge.vue';

/** "Walk-in" (added at the counter) or "Customer" (registered). */
defineProps({ walkIn: Boolean });
</script>

<template>
    <Badge :tone="walkIn ? 'success' : 'info'">{{ walkIn ? 'Walk-in' : 'Customer' }}</Badge>
</template>
