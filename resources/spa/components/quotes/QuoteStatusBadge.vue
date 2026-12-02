<script setup>
import { computed } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import { QUOTE_STATUS } from '@/lib/quotes';

const props = defineProps({ status: { type: String, default: 'Requested' } });
const entry = computed(() => QUOTE_STATUS[props.status] ?? [props.status || 'Requested', 'neutral']);
</script>

<template>
    <Badge :tone="entry[1]" dot>{{ entry[0] }}</Badge>
</template>
