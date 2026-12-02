<script setup>
import { computed } from 'vue';
import { STATUS, TONE_CLASS } from './tones';

const props = defineProps({ status: { type: String, required: true } });
const entry = computed(() => STATUS[props.status] ?? [props.status.replace(/_/g, ' ').toLowerCase(), 'neutral']);
</script>

<template>
    <span :class="['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md px-1.5 py-0.5 text-xs font-medium capitalize ring-1 ring-inset', TONE_CLASS[entry[1]]]">
        <span class="size-1.5 rounded-full bg-current" />
        {{ entry[0] }}
    </span>
</template>
