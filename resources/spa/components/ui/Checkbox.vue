<script setup>
/** Checkbox with label slot. v-model boolean (or array with `value`). */
const model = defineModel({ type: [Boolean, Array], default: false });
defineProps({ value: { type: [String, Number], default: undefined }, hint: { type: String, default: null } });
</script>

<template>
    <label class="flex cursor-pointer select-none items-start gap-2.5 text-sm">
        <input v-model="model" type="checkbox" :value="value" class="mt-0.5 size-4 shrink-0 rounded border-input accent-[var(--primary)]" />
        <span v-if="$slots.default || hint">
            <slot />
            <span v-if="hint" class="block text-xs text-muted-foreground">{{ hint }}</span>
        </span>
    </label>
</template>
