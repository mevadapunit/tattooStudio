<script setup>
import { useId } from 'vue';
import { cn } from '@/lib/utils';

/** Label + control + hint. The default slot receives { id } for the control. */
const props = defineProps({ label: { type: String, required: true }, hint: { type: String, default: null }, class: { type: String, default: '' } });
const id = useId();
</script>

<template>
    <div :class="cn('space-y-1', props.class)">
        <label :for="id" class="block text-[12px] font-medium text-foreground/80">{{ label }}</label>
        <slot :id="id" />
        <p v-if="hint || $slots.hint" class="text-[11px] leading-snug text-muted-foreground"><slot name="hint">{{ hint }}</slot></p>
    </div>
</template>
