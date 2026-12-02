<script setup>
import Badge from '@/components/ui/Badge.vue';

defineProps({ status: { type: String, required: true }, archived: Boolean });
</script>

<template>
    <Badge v-if="archived" tone="neutral" dot>Archived</Badge>
    <Badge v-else-if="status === 'PAID'" tone="success" dot>Paid</Badge>
    <Badge v-else-if="status === 'PARTIAL'" tone="warning" dot>Balance due</Badge>
    <Badge v-else tone="danger" dot>Unpaid</Badge>
</template>
