<script setup>
import { computed } from 'vue';
import NumberField from './NumberField.vue';
import TextField from './TextField.vue';

/** "38px" ↔ 38 (other CSS values fall back to a text field). */
const props = defineProps({ label: { type: String, required: true }, modelValue: { type: String, default: undefined }, placeholder: { type: String, default: undefined }, hint: { type: String, default: null } });
const emit = defineEmits(['update:modelValue']);
const n = computed(() => (props.modelValue && /^-?[\d.]+px$/.test(props.modelValue) ? Number(props.modelValue.slice(0, -2)) : undefined));
</script>

<template>
    <TextField v-if="modelValue && n === undefined" :label="label" :model-value="modelValue" :hint="hint ?? 'CSS value'" @update:model-value="emit('update:modelValue', $event || undefined)" />
    <NumberField v-else :label="label" :model-value="n" unit="px" :placeholder="placeholder" :hint="hint" @update:model-value="emit('update:modelValue', $event === undefined ? undefined : `${$event}px`)" />
</template>
