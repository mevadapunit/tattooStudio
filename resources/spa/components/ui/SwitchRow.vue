<script setup>
import Switch from './Switch.vue';

/** Setting row: title + description on the left, switch on the right. */
const model = defineModel({ type: Boolean, default: false });
defineProps({ title: { type: String, required: true }, description: { type: String, default: null }, disabled: Boolean });
</script>

<template>
    <label class="flex cursor-pointer items-start justify-between gap-4 py-3">
        <span class="min-w-0">
            <span class="block text-sm font-medium">{{ title }}</span>
            <span v-if="description" class="mt-0.5 block text-[13px] text-muted-foreground">{{ description }}</span>
        </span>
        <Switch v-model="model" :disabled="disabled" />
    </label>
</template>
