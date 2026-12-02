<script setup>
import { computed } from 'vue';
import { format } from 'date-fns';
import Badge from '@/components/ui/Badge.vue';

/** Expiry pill: red when expired, amber within 30 days. `day` = "yyyy-MM-dd"; `monthOnly` shows "June 2027". */
const props = defineProps({ day: { type: String, default: null }, monthOnly: Boolean });
const info = computed(() => {
    if (!props.day) return null;
    const at = new Date(`${props.day}T12:00:00`);
    const days = Math.ceil((at.getTime() - Date.now()) / 86400000);
    const label = format(at, props.monthOnly ? 'MMMM yyyy' : 'MMM d, yyyy');
    if (days < 0) return { tone: 'danger', text: `Expired ${label}` };
    if (days <= 30) return { tone: 'warning', text: `Expires ${label}` };
    return { tone: 'success', text: `Valid until ${label}` };
});
</script>

<template>
    <Badge v-if="!info" tone="neutral">No date</Badge>
    <Badge v-else :tone="info.tone" dot>{{ info.text }}</Badge>
</template>
