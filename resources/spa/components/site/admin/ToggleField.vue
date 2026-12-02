<script setup>
import { useId } from 'vue';
import Switch from '@/components/ui/Switch.vue';

defineProps({ label: { type: String, required: true }, modelValue: Boolean, hint: { type: String, default: null } });
const emit = defineEmits(['update:modelValue']);
const id = useId();
</script>

<template>
    <div class="flex items-start justify-between gap-3">
        <label :for="id" class="text-[12px] font-medium text-foreground/80">
            {{ label }}
            <span v-if="hint" class="mt-0.5 block text-[11px] font-normal text-muted-foreground">{{ hint }}</span>
        </label>
        <Switch :id="id" :model-value="modelValue" @update:model-value="emit('update:modelValue', $event)" />
    </div>
</template>
