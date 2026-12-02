<script setup>
import { RouterLink } from 'vue-router';
import { ArrowLeft } from 'lucide-vue-next';

/** Page title row. `back` = { to, label } shows a back link above the title. Slots: actions, meta. */
defineProps({ title: { type: String, required: true }, description: { type: String, default: null }, back: { type: Object, default: null } });
</script>

<template>
    <div class="mb-6 animate-page space-y-2">
        <RouterLink v-if="back" :to="back.to" class="inline-flex items-center gap-1 text-[13px] font-medium text-muted-foreground transition-colors hover:text-foreground">
            <ArrowLeft class="size-3.5" /> {{ back.label }}
        </RouterLink>
        <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
                    <slot name="meta" />
                </div>
                <p v-if="description || $slots.description" class="text-sm text-muted-foreground"><slot name="description">{{ description }}</slot></p>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
        </div>
    </div>
</template>
