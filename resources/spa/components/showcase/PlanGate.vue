<script setup>
import { Sparkles } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

/** Shown instead of a page when the artist's Limited Access plan doesn't include the feature. */
defineProps({ title: { type: String, required: true }, message: { type: String, default: null } });
</script>

<template>
    <div class="card overflow-hidden">
        <div class="relative flex flex-col items-center px-6 py-14 text-center">
            <div class="absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-accent-soft/70 to-transparent" />
            <div class="relative mb-4 grid size-12 place-items-center rounded-xl border bg-card text-accent shadow-sm"><Sparkles class="size-5" /></div>
            <p class="relative text-base font-semibold">{{ title }} is a paid feature</p>
            <p class="relative mt-1 max-w-md text-[13px] text-muted-foreground">{{ message || 'Upgrade your subscription plan to unlock this feature.' }}</p>
            <Button class="relative mt-5" to="/studio/subscription"><Sparkles /> See plans</Button>
        </div>
    </div>
</template>
