<script setup>
import { cn } from '@/lib/utils';

defineProps({ score: { type: Number, required: true } });
</script>

<template>
    <span :class="cn('inline-block size-2.5 rounded-full', score >= 85 ? 'bg-success' : score >= 60 ? 'bg-warning' : 'bg-danger')" :aria-label="`SEO score ${score}`" />
</template>
