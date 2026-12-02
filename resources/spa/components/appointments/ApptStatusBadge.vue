<script setup>
import { computed } from 'vue';
import { APPT_STATUS } from '@/lib/appointments';
import Badge from '@/components/ui/Badge.vue';

/** Appointment status with the artist-side label (e.g. "Held · awaiting deposit"). */
const props = defineProps({ status: { type: String, default: null } });
const meta = computed(() => (props.status ? APPT_STATUS[props.status] : null));
</script>

<template>
    <Badge :tone="meta?.tone ?? 'neutral'" dot>{{ meta?.label ?? (status ? status.replace(/_/g, ' ').toLowerCase() : 'No status') }}</Badge>
</template>
