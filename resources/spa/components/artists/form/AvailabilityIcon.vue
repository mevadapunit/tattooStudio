<script setup>
import { CheckCircle2, XCircle } from 'lucide-vue-next';
import Spinner from '@/components/ui/Spinner.vue';

/** Trailing icon for a live-checked input: spinner, available, taken. state = { pending, result }. */
defineProps({ state: { type: Object, required: true } });
</script>

<template>
    <Spinner v-if="state.pending" class="mr-1.5 size-4 text-muted-foreground" />
    <CheckCircle2 v-else-if="state.result?.available" class="mr-1.5 size-4 text-success" aria-label="Available" />
    <XCircle v-else-if="state.result" class="mr-1.5 size-4 text-danger" aria-label="Not available" />
</template>
