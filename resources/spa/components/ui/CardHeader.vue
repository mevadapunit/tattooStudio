<script setup>
defineProps({ title: { type: String, required: true }, description: { type: String, default: null } });
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-3 border-b px-5 py-4">
        <div class="min-w-0 space-y-0.5">
            <h2 class="text-[15px] font-semibold">{{ title }}</h2>
            <p v-if="description || $slots.description" class="text-[13px] text-muted-foreground">
                <slot name="description">{{ description }}</slot>
            </p>
        </div>
        <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2"><slot name="actions" /></div>
    </div>
</template>
