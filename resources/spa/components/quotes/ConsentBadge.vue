<script setup>
import { computed } from 'vue';
import { CheckCircle2, Clock3, FileWarning, Send } from 'lucide-vue-next';
import Badge from '@/components/ui/Badge.vue';
import { CONSENT } from '@/lib/quotes';

const props = defineProps({ state: { type: String, default: 'not_sent' } });
const entry = computed(() => CONSENT[props.state] ?? CONSENT.not_sent);
const icon = computed(() => ({ submitted: CheckCircle2, sent: Clock3, not_sent: Send })[props.state] ?? FileWarning);
</script>

<template>
    <Badge :tone="entry[1]"><component :is="icon" class="size-3" /> {{ entry[0] }}</Badge>
</template>
