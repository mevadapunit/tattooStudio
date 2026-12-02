<script setup>
import { computed } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import { APPT_STATUS, SHORT_STATUS } from '@/lib/customer/constants';

/** Appointment status with the customer wording ("Time Held · Deposit Due"); `short` uses the compact chip. */
const props = defineProps({ status: { type: String, default: null }, short: Boolean, heldExpired: Boolean });
const entry = computed(() => {
    if (!props.status) return ['Pending', 'neutral'];
    if (props.heldExpired) return ['Not booked · held time passed', 'neutral'];
    if (props.short) return SHORT_STATUS[props.status] ?? [props.status, 'neutral'];
    return APPT_STATUS[props.status] ?? SHORT_STATUS[props.status] ?? [props.status, 'neutral'];
});
</script>

<template>
    <Badge :tone="entry[1]" dot>{{ entry[0] }}</Badge>
</template>
