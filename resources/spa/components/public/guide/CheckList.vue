<script setup>
import { Check } from 'lucide-vue-next';

defineProps({ items: { type: Array, required: true }, mono: Boolean, muted: { type: String, default: null } });
</script>

<template>
    <ul class="grid gap-2 sm:grid-cols-2">
        <li v-for="it in items" :key="it" class="flex items-center gap-2 rounded-lg border bg-muted/40 px-3 py-2 text-sm">
            <Check class="size-4 shrink-0 text-success" />
            <span :class="['min-w-0 break-words', mono && 'font-mono text-[13px]']">{{ it }}</span>
        </li>
        <li v-if="muted" class="flex items-center break-words rounded-lg border border-dashed px-3 py-2 font-mono text-[13px] text-muted-foreground">{{ muted }}</li>
    </ul>
</template>
