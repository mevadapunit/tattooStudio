<script setup>
defineProps({ title: { type: String, required: true }, subtitle: { type: String, default: null } });
</script>

<template>
    <div class="mb-7 space-y-2">
        <div v-if="$slots.icon" class="mb-4 grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary [&_svg]:size-6"><slot name="icon" /></div>
        <h1 class="text-2xl font-semibold tracking-tight sm:text-[1.75rem]">{{ title }}</h1>
        <p v-if="subtitle || $slots.subtitle" class="text-[15px] text-muted-foreground"><slot name="subtitle">{{ subtitle }}</slot></p>
    </div>
</template>
