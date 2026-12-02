<script setup>
/** Big-number row used in money summaries. */
defineProps({ label: { type: String, required: true }, value: { type: [String, Number], default: '' }, strong: Boolean, hint: { type: String, default: null }, tone: { type: String, default: null } });
</script>

<template>
    <div :class="['flex items-baseline justify-between gap-3 py-1.5 text-[13px]', strong && 'border-t pt-2.5 text-sm font-semibold']">
        <span :class="!strong && 'text-muted-foreground'">
            {{ label }}<span v-if="hint" class="ml-1 text-xs font-normal text-muted-foreground">{{ hint }}</span>
        </span>
        <span :class="['tabular', tone === 'danger' && 'text-danger', tone === 'success' && 'text-success']"><slot>{{ value }}</slot></span>
    </div>
</template>
