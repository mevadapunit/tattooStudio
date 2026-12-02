<script setup>
import { asset } from '@/lib/utils';

/** Wordmark + title block at the top of every printed document. */
defineProps({ title: { type: String, required: true }, subtitle: { type: String, default: null } });
const ink = asset('spa/brand/logo-ink.png');
const paper = asset('spa/brand/logo-paper.png');
</script>

<template>
    <header class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b pb-5">
        <div>
            <img :src="ink" alt="TattooMe" width="896" height="143" class="print-logo-ink h-6 w-auto dark:hidden" />
            <img :src="paper" alt="" aria-hidden="true" width="896" height="143" class="print-logo-paper hidden h-6 w-auto dark:block" />
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">{{ title }}</h1>
            <div v-if="subtitle || $slots.subtitle" class="print-muted mt-1 text-sm text-muted-foreground"><slot name="subtitle">{{ subtitle }}</slot></div>
        </div>
        <div v-if="$slots.right" class="print-muted text-right text-[13px] text-muted-foreground"><slot name="right" /></div>
    </header>
</template>
