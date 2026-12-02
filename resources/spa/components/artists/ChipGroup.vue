<script setup>
import { Check } from 'lucide-vue-next';

/** Multi-select as toggle chips (languages, payment methods, won't-do, offerings). */
const model = defineModel({ type: Array, default: () => [] });
defineProps({ options: { type: Array, required: true }, labels: { type: Object, default: () => ({}) }, invalid: Boolean, label: { type: String, default: null } });
const toggle = (o) => (model.value = model.value.includes(o) ? model.value.filter((x) => x !== o) : [...model.value, o]);
</script>

<template>
    <div role="group" :aria-label="label" :class="['flex flex-wrap gap-2', invalid && 'rounded-lg ring-1 ring-danger/40 ring-offset-4 ring-offset-card']">
        <button
            v-for="o in options"
            :key="o"
            type="button"
            :aria-pressed="model.includes(o)"
            :class="[
                'inline-flex h-8 items-center gap-1.5 rounded-full border px-3 text-[13px] font-medium transition-all active:scale-[0.97]',
                model.includes(o) ? 'border-primary bg-primary-soft text-primary shadow-xs' : 'bg-card text-muted-foreground hover:border-foreground/25 hover:text-foreground',
            ]"
            @click="toggle(o)"
        >
            <span :class="['grid size-3.5 place-items-center rounded-full transition-all', model.includes(o) ? 'bg-primary text-primary-foreground' : 'border border-current opacity-40']">
                <Check v-if="model.includes(o)" class="size-2.5" :stroke-width="3.5" />
            </span>
            {{ labels[o] ?? o }}
        </button>
    </div>
</template>
