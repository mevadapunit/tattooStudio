<script setup>
import { computed } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import { REFERRAL_STATUS } from '@/lib/customers';

const props = defineProps({ status: { type: String, default: null } });
const entry = computed(() => REFERRAL_STATUS[props.status] ?? [props.status ?? 'Unknown', 'neutral']);
</script>

<template>
    <Badge :tone="entry[1]" dot>{{ entry[0] }}</Badge>
</template>
