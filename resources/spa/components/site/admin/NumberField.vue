<script setup>
import { cn } from '@/lib/utils';
import Input from '@/components/ui/Input.vue';
import Row from './Row.vue';

/** Without its own min / max a number stays within ±10000 (pixels, sizes). */
const props = defineProps({
    label: { type: String, required: true },
    modelValue: { type: Number, default: undefined },
    unit: { type: String, default: null },
    min: { type: Number, default: -10000 },
    max: { type: Number, default: 10000 },
    step: { type: Number, default: undefined },
    placeholder: { type: String, default: undefined },
    hint: { type: String, default: null },
});
const emit = defineEmits(['update:modelValue']);
function onInput(v) {
    const raw = String(v ?? '').slice(0, 8);
    if (raw === '') return emit('update:modelValue', undefined);
    const n = Number(raw);
    if (Number.isFinite(n)) emit('update:modelValue', n > props.max ? props.max : n < 0 && n < props.min ? props.min : n);
}
</script>

<template>
    <Row :label="label" :hint="hint">
        <template #default="{ id }">
            <div class="relative">
                <Input
                    :id="id"
                    type="number"
                    inputmode="decimal"
                    :model-value="modelValue ?? ''"
                    :min="min"
                    :max="max"
                    :step="step"
                    :placeholder="placeholder"
                    :class="cn('h-8 text-sm sm:h-8', unit && 'pr-9')"
                    @update:model-value="onInput"
                />
                <span v-if="unit" class="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-[11px] text-muted-foreground">{{ unit }}</span>
            </div>
        </template>
    </Row>
</template>
