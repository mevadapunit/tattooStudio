<script setup>
import { computed } from 'vue';
import { Clock3, MailX, Star } from 'lucide-vue-next';
import { REVIEW_STATUS } from '@/lib/reviews';
import Badge from '@/components/ui/Badge.vue';

const props = defineProps({ status: { type: String, required: true } });
const meta = computed(() => REVIEW_STATUS[props.status] ?? { label: props.status, tone: 'neutral' });
const icon = computed(() => (props.status === 'reviewed' ? Star : props.status === 'no_email' ? MailX : Clock3));
</script>

<template>
    <Badge :tone="meta.tone"><component :is="icon" class="size-3" /> {{ meta.label }}</Badge>
</template>
