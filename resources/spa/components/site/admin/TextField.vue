<script setup>
import { cn } from '@/lib/utils';
import Input from '@/components/ui/Input.vue';
import Textarea from '@/components/ui/Textarea.vue';
import Row from './Row.vue';

const props = defineProps({
    label: { type: String, required: true },
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: undefined },
    hint: { type: String, default: null },
    multiline: Boolean,
    mono: Boolean,
    list: { type: String, default: undefined },
    maxlength: { type: Number, default: undefined },
    disabled: Boolean,
});
const emit = defineEmits(['update:modelValue']);
const max = () => props.maxlength ?? (props.multiline ? 5000 : 255);
</script>

<template>
    <Row :label="label" :hint="hint">
        <template #default="{ id }">
            <Textarea
                v-if="multiline"
                :id="id"
                :model-value="modelValue ?? ''"
                :maxlength="max()"
                :placeholder="placeholder"
                rows="4"
                :class="cn('text-sm', mono && 'font-mono text-xs')"
                @update:model-value="emit('update:modelValue', $event)"
            />
            <Input
                v-else
                :id="id"
                :list="list"
                :model-value="modelValue ?? ''"
                :maxlength="max()"
                :placeholder="placeholder"
                :disabled="disabled"
                :class="cn('h-8 text-sm sm:h-8', mono && 'font-mono text-xs')"
                @update:model-value="emit('update:modelValue', $event)"
            />
        </template>
        <template v-if="$slots.hint" #hint><slot name="hint" /></template>
    </Row>
</template>
