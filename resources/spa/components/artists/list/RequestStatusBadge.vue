<script setup>
import Badge from '@/components/ui/Badge.vue';

/** Artist request state: new / approved / onboarded / rejected. */
defineProps({ status: { type: String, required: true } });
const META = { new: ['New', 'info'], approved: ['Approved', 'success'], onboarded: ['Onboarded', 'success'], rejected: ['Rejected', 'danger'] };
</script>

<template>
    <Badge :tone="(META[status] ?? META.new)[1]" dot>{{ (META[status] ?? META.new)[0] }}</Badge>
</template>
