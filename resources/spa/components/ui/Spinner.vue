<script setup>
import { useMergedAttrs } from '@/lib/attrs';

defineOptions({ inheritAttrs: false });
const { cls, rest } = useMergedAttrs('size-5 animate-spin');
</script>

<template>
    <svg :class="cls" v-bind="rest" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="9.5" stroke="currentColor" stroke-opacity="0.2" stroke-width="3" />
        <path d="M21.5 12a9.5 9.5 0 0 0-9.5-9.5" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
    </svg>
</template>
