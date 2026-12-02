<script setup>
import Switch from '@/components/ui/Switch.vue';

/** Yes / no tile used for the amenities. */
const model = defineModel({ type: Boolean, default: false });
defineProps({ label: { type: String, required: true } });
</script>

<template>
    <label :class="['flex cursor-pointer items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 transition-colors', model ? 'border-primary/40 bg-primary-soft/40' : 'bg-card hover:bg-muted/40']">
        <span class="text-[13px] font-medium">{{ label }}</span>
        <Switch v-model="model" :aria-label="label" />
    </label>
</template>
