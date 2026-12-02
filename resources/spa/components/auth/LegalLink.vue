<script setup>
defineProps({ href: { type: String, required: true } });
</script>

<template>
    <a :href="href" target="_blank" rel="noopener" class="font-semibold text-primary hover:underline"><slot /></a>
</template>
