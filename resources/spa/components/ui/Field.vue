<script setup>
import { useId } from 'vue';

/**
 * Label + control + hint/error, wired for screen readers. The default slot receives
 * { id, invalid, describedby } to bind on the control.
 */
const props = defineProps({
    label: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: Boolean,
});
const id = useId();
const msgId = `${id}-msg`;
</script>

<template>
    <div class="space-y-1.5">
        <div v-if="label || $slots.action" class="flex items-center justify-between gap-2">
            <label v-if="label" :for="id" class="text-[13px] font-medium text-foreground/90">
                {{ label }}<span v-if="required" class="ml-0.5 text-danger">*</span>
            </label>
            <slot name="action" />
        </div>
        <slot :id="id" :invalid="Boolean(error)" :describedby="error || hint ? msgId : undefined" />
        <p v-if="error" :id="msgId" role="alert" class="animate-fade-in text-[13px] font-medium text-danger">{{ error }}</p>
        <p v-else-if="hint" :id="msgId" class="text-[13px] text-muted-foreground">{{ hint }}</p>
    </div>
</template>
