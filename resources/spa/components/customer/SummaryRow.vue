<script setup>
defineProps({ label: { type: String, required: true }, value: { type: [String, Number], default: null }, strong: Boolean });
</script>

<template>
    <div class="flex items-center justify-between gap-4 py-2 text-sm">
        <span class="text-muted-foreground">{{ label }}</span>
        <span :class="['tabular min-w-0 text-right', strong && 'font-semibold']"><slot>{{ value ?? '—' }}</slot></span>
    </div>
</template>
