<script setup>
import { ArrowLeft, Lock, Sparkles } from 'lucide-vue-next';
import Button from '../ui/Button.vue';
import { PLAN_RESTRICTED_MESSAGE, UPGRADE_TO } from './plan';

/** Full-page lock shown instead of a gated page on Limited Access (tattoome-next LockedPage). */
defineProps({ title: { type: String, required: true }, message: { type: String, default: null }, studioAdmin: Boolean });
</script>

<template>
    <div class="card mx-auto mt-4 max-w-2xl overflow-hidden">
        <div class="relative flex flex-col items-center px-6 py-14 text-center">
            <div class="absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-accent-soft/70 to-transparent" />
            <div class="relative mb-4 grid size-12 place-items-center rounded-xl border bg-card text-accent shadow-[var(--shadow-card)]"><Lock class="size-5" /></div>
            <h1 class="relative text-lg font-semibold tracking-tight">{{ title }} isn't included in your plan</h1>
            <p class="relative mt-1 max-w-md text-[13px] text-muted-foreground">{{ message || PLAN_RESTRICTED_MESSAGE }}</p>
            <div class="relative mt-5 flex flex-wrap justify-center gap-2">
                <Button variant="outline" to="/studio"><ArrowLeft /> Back to dashboard</Button>
                <Button v-if="!studioAdmin" :to="UPGRADE_TO"><Sparkles /> Upgrade plan</Button>
            </div>
        </div>
    </div>
</template>
