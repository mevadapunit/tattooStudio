<script setup>
import Input from '@/components/ui/Input.vue';
import Row from './Row.vue';

const props = defineProps({ label: { type: String, required: true }, modelValue: { type: String, default: undefined }, hint: { type: String, default: null } });
const emit = defineEmits(['update:modelValue']);
function toHex(c) {
    if (!c) return '#000000';
    if (/^#[0-9a-f]{6}$/i.test(c)) return c;
    if (/^#[0-9a-f]{3}$/i.test(c)) return `#${[...c.slice(1)].map((x) => x + x).join('')}`;
    const m = /rgba?\((\d+),\s*(\d+),\s*(\d+)/.exec(c);
    return m ? `#${[m[1], m[2], m[3]].map((x) => Number(x).toString(16).padStart(2, '0')).join('')}` : '#000000';
}
</script>

<template>
    <Row :label="label" :hint="hint">
        <template #default="{ id }">
            <div class="flex items-center gap-2">
                <input type="color" :aria-label="`${label} picker`" :value="toHex(modelValue)" class="h-8 w-10 shrink-0 cursor-pointer rounded-md border bg-card p-0.5" @input="emit('update:modelValue', $event.target.value)" />
                <Input :id="id" :model-value="modelValue ?? ''" maxlength="64" placeholder="Default" class="h-8 font-mono text-xs sm:h-8" @update:model-value="emit('update:modelValue', $event || undefined)" />
            </div>
        </template>
    </Row>
</template>
