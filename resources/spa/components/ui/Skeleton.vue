<script setup>
import { useMergedAttrs } from '@/lib/attrs';

defineOptions({ inheritAttrs: false });
const { cls, rest } = useMergedAttrs('skeleton h-4 w-full');
</script>

<template>
    <div aria-hidden="true" :class="cls" v-bind="rest" />
</template>
