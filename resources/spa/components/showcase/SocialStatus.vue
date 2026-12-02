<script setup>
import { computed } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import BrandIcon from './BrandIcon.vue';

/** Meta post status of an artwork: a badge per platform, or "Not published". social = { facebook, instagram } */
const props = defineProps({ social: { type: Object, required: true } });
const items = computed(() =>
    [
        ['facebook', 'Facebook'],
        ['instagram', 'Instagram'],
    ]
        .map(([key, name]) => ({ key, name, status: props.social[key]?.status }))
        .filter((s) => s.status === 'posted' || s.status === 'failed'),
);
</script>

<template>
    <span v-if="!items.length" class="text-xs text-muted-foreground">Not published</span>
    <span v-else class="flex flex-wrap gap-1">
        <Badge v-for="s in items" :key="s.key" :tone="s.status === 'posted' ? 'success' : 'danger'">
            <BrandIcon :name="s.key" class="size-3" /> {{ s.status === 'posted' ? s.name : `${s.name} failed` }}
        </Badge>
    </span>
</template>
