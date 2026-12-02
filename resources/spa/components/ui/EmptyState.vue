<script setup>
import { Inbox } from 'lucide-vue-next';

defineProps({
    icon: { type: [Object, Function], default: () => Inbox },
    title: { type: String, required: true },
    body: { type: String, default: null },
});
</script>

<template>
    <div class="flex animate-fade-in flex-col items-center px-6 py-14 text-center">
        <div class="relative mb-4">
            <div class="absolute inset-0 -z-10 scale-150 rounded-full bg-primary/5 blur-xl" />
            <div class="grid size-12 place-items-center rounded-xl border bg-card text-muted-foreground shadow-[var(--shadow-card)]">
                <component :is="icon" class="size-5" />
            </div>
        </div>
        <p class="text-sm font-semibold">{{ title }}</p>
        <p v-if="body" class="mt-1 max-w-sm text-[13px] text-muted-foreground">{{ body }}</p>
        <div v-if="$slots.action" class="mt-5"><slot name="action" /></div>
    </div>
</template>
