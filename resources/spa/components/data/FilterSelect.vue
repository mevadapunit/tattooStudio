<script setup>
import { computed } from 'vue';
import { ChevronDown, CirclePlus } from 'lucide-vue-next';

/** Dashed filter pill backed by a native select. options: [{ value, label }]; '' / 'all' = no filter. */
const model = defineModel({ type: [String, Number], default: '' });
const props = defineProps({ label: { type: String, required: true }, options: { type: Array, required: true }, allValue: { type: [String, Number], default: '' } });
const active = computed(() => model.value !== props.allValue && model.value !== '' && model.value != null);
const current = computed(() => props.options.find((o) => String(o.value) === String(model.value))?.label);
</script>

<template>
    <label
        :class="[
            'relative inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 text-[13px] font-medium transition-colors focus-within:ring-[3px] focus-within:ring-primary/15',
            active ? 'border-solid border-primary/40 bg-primary-soft/50' : 'border-dashed text-muted-foreground hover:bg-muted hover:text-foreground',
        ]"
    >
        <CirclePlus v-if="!active" class="size-3.5" />
        <span>{{ label }}</span>
        <template v-if="active">
            <span class="h-3.5 w-px bg-border" />
            <span class="max-w-40 truncate text-primary">{{ current }}</span>
        </template>
        <ChevronDown class="size-3.5 opacity-60" />
        <select v-model="model" class="absolute inset-0 cursor-pointer opacity-0" :aria-label="label">
            <option :value="allValue">All</option>
            <option v-for="o in options" :key="o.value" :value="o.value">{{ o.label }}</option>
        </select>
    </label>
</template>
