<script setup>
import Spinner from './Spinner.vue';

defineProps({ label: { type: String, default: 'Loading' } });
</script>

<template>
    <div role="status" class="flex flex-col items-center justify-center gap-3 py-16 text-muted-foreground">
        <Spinner class="size-7 text-primary" />
        <span class="text-sm">{{ label }}…</span>
    </div>
</template>
