<script setup>
import { useMergedAttrs } from '@/lib/attrs';
import { FIELD } from './fieldClass';

/** Styled <select>. options: [{ value, label }] or use the default slot for <option>s. */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: [String, Number, null], default: '' });
defineProps({ options: { type: Array, default: null }, placeholder: { type: String, default: null }, invalid: Boolean });
const { cls, rest } = useMergedAttrs(
    `${FIELD} h-10 sm:h-9 appearance-none bg-[url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%23888' stroke-width='2'%3E%3Cpath d='m4 6 4 4 4-4'/%3E%3C/svg%3E")] bg-[right_0.75rem_center] bg-no-repeat pr-10`,
);
</script>

<template>
    <select v-model="model" :class="cls" v-bind="rest" :aria-invalid="invalid || undefined">
        <option v-if="placeholder !== null" value="" disabled>{{ placeholder }}</option>
        <template v-if="options">
            <option v-for="o in options" :key="o.value" :value="o.value">{{ o.label }}</option>
        </template>
        <slot />
    </select>
</template>
