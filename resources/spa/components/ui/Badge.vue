<script setup>
import { TONE_CLASS } from './tones';

defineProps({ tone: { type: String, default: 'neutral' }, dot: Boolean });
</script>

<template>
    <span :class="['inline-flex min-w-0 max-w-full items-center gap-1.5 whitespace-normal rounded-md px-1.5 py-0.5 text-xs font-medium leading-snug ring-1 ring-inset sm:shrink-0 sm:whitespace-nowrap', TONE_CLASS[tone]]">
        <span v-if="dot" class="size-1.5 rounded-full bg-current" />
        <slot />
    </span>
</template>
