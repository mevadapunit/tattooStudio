<script setup>
import { Star } from 'lucide-vue-next';
import { RATING_LABEL } from '@/lib/reviews';

/** Read-only stars, e.g. ★★★★☆. */
defineProps({ rating: { type: Number, required: true }, size: { type: String, default: 'size-4' } });
</script>

<template>
    <span class="inline-flex items-center gap-0.5" role="img" :aria-label="`${rating} out of 5 stars`" :title="RATING_LABEL[rating]">
        <Star v-for="n in 5" :key="n" aria-hidden="true" :class="[size, n <= rating ? 'fill-warning text-warning' : 'text-muted-foreground/30']" />
    </span>
</template>
