<script setup>
import Ext from './Ext.vue';

defineProps({ label: { type: String, required: true }, links: { type: Array, required: true } });
</script>

<template>
    <div class="flex flex-wrap items-center gap-2 text-sm">
        <span class="mr-1 text-xs font-semibold uppercase tracking-wider text-muted-foreground">{{ label }}</span>
        <Ext v-for="[text, href] in links" :key="href" :href="href" :text="text" />
    </div>
</template>
