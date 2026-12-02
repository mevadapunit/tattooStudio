<script setup>
import { computed } from 'vue';
import { TONE_CLASS } from '@/components/ui/tones';

/** Pending / Approved / Rejected badge (the shared STATUS map has no review statuses); same look as StatusBadge. */
const props = defineProps({ status: { type: String, required: true } });
const MAP = { PENDING: ['Pending', 'warning'], APPROVED: ['Approved', 'success'], REJECTED: ['Rejected', 'danger'] };
const entry = computed(() => MAP[props.status] ?? [props.status.toLowerCase(), 'neutral']);
</script>

<template>
    <span :class="['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md px-1.5 py-0.5 text-xs font-medium ring-1 ring-inset', TONE_CLASS[entry[1]]]">
        <span class="size-1.5 rounded-full bg-current" />
        {{ entry[0] }}
    </span>
</template>
