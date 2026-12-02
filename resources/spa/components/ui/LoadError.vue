<script setup>
import { CloudOff } from 'lucide-vue-next';
import Button from './Button.vue';

/** Inline "couldn't load" block with a retry button. */
defineProps({ error: { type: [Object, Error], default: null }, title: { type: String, default: "Couldn't load this" } });
const emit = defineEmits(['retry']);
</script>

<template>
    <div class="flex animate-fade-in flex-col items-center px-6 py-12 text-center" role="alert">
        <div class="mb-3 grid size-11 place-items-center rounded-xl bg-danger-soft text-danger"><CloudOff class="size-5" /></div>
        <p class="text-sm font-semibold">{{ title }}</p>
        <p class="mt-1 max-w-sm text-[13px] text-muted-foreground">{{ error?.message || 'Please try again.' }}</p>
        <Button variant="outline" size="sm" class="mt-4" @click="emit('retry')">Try again</Button>
    </div>
</template>
