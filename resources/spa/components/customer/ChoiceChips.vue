<script setup>
/** Pill radio group (Blade radio buttons for color, budget, age group, timeframe). */
const model = defineModel({ type: String, default: '' });
defineProps({ options: { type: Array, required: true }, invalid: Boolean });
</script>

<template>
    <div role="radiogroup" :aria-invalid="invalid || undefined" class="flex flex-wrap gap-2">
        <button
            v-for="o in options"
            :key="o"
            type="button"
            role="radio"
            :aria-checked="model === o"
            :class="[
                'h-9 rounded-full border px-3.5 text-[13px] font-medium transition-all active:scale-[0.97]',
                model === o ? 'border-primary bg-primary-soft text-primary ring-2 ring-primary/15' : 'bg-card text-foreground/80 hover:border-foreground/25',
                invalid && model !== o && 'border-danger/50',
            ]"
            @click="model = o"
        >
            {{ o }}
        </button>
    </div>
</template>
