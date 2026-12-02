<script setup>
/** Numbered step; screenshots and notes nest under the text. */
defineProps({ n: { type: String, required: true } });
</script>

<template>
    <li class="flex gap-3">
        <span class="tabular mt-px grid size-6 shrink-0 place-items-center rounded-full border border-accent/50 text-xs font-semibold text-accent">{{ n }}</span>
        <div class="min-w-0 flex-1 text-[15px] leading-relaxed"><slot /></div>
    </li>
</template>
