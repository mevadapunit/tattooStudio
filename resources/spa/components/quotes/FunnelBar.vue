<script setup>
/** Compact walk-in progress for a list row: one segment per stage and "Step 3 of 8 · Book a time". */
defineProps({ funnel: { type: Object, required: true } });
const WORD = { done: 'done', current: 'next step', upcoming: 'still to come', skipped: 'skipped' };
const SEGMENT = { done: 'bg-success', current: 'bg-primary', upcoming: 'bg-border', skipped: 'bg-muted-foreground/25' };
</script>

<template>
    <div class="min-w-36" :aria-label="funnel.complete ? 'All walk-in steps done' : `Step ${funnel.step} of ${funnel.total}: ${funnel.label}`">
        <div class="flex gap-0.5" aria-hidden="true">
            <span v-for="s in funnel.steps" :key="s.key" :title="`${s.label}: ${WORD[s.state]}`" :class="['h-1.5 flex-1 rounded-full', SEGMENT[s.state], s.state === 'current' && 'animate-pulse']" />
        </div>
        <p class="mt-1 text-[11px] font-medium text-muted-foreground">
            <span v-if="funnel.complete" class="text-success">All done · saved as a customer</span>
            <template v-else><span class="tabular">Step {{ funnel.step }} of {{ funnel.total }}</span> · <span class="text-foreground">{{ funnel.label }}</span></template>
        </p>
    </div>
</template>
