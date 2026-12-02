<script setup>
import { money } from '@/lib/utils';

/** Quoted price; the original price struck through when the artist offered a discount. */
defineProps({ price: { type: Number, default: null }, original: { type: Number, default: null }, discounted: Boolean });
</script>

<template>
    <span v-if="price == null" class="text-muted-foreground">—</span>
    <span v-else class="tabular inline-flex items-baseline gap-1.5">
        <span class="font-semibold">{{ money(price) }}</span>
        <span v-if="discounted && original != null && original > price" class="text-xs text-muted-foreground line-through">{{ money(original) }}</span>
    </span>
</template>
