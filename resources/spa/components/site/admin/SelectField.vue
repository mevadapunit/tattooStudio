<script setup>
import NativeSelect from '@/components/ui/NativeSelect.vue';
import Row from './Row.vue';

defineProps({ label: { type: String, required: true }, modelValue: { type: [String, Number], default: undefined }, options: { type: Array, required: true }, hint: { type: String, default: null } });
const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <Row :label="label" :hint="hint">
        <template #default="{ id }">
            <NativeSelect :id="id" :model-value="modelValue ?? ''" class="h-8 text-sm sm:h-8" @update:model-value="emit('update:modelValue', $event === '' ? undefined : $event)">
                <option v-for="o in options" :key="o.value" :value="o.value">{{ o.label }}</option>
            </NativeSelect>
        </template>
    </Row>
</template>
