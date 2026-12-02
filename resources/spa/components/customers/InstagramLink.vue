<script setup>
import { instagramLabel } from '@/lib/customers';

defineProps({ handle: { type: String, default: null }, url: { type: String, default: null } });
</script>

<template>
    <span v-if="!handle" class="text-muted-foreground">—</span>
    <a v-else-if="url" :href="url" target="_blank" rel="noreferrer" class="text-primary hover:underline" @click.stop>{{ instagramLabel(handle) }}</a>
    <span v-else>{{ instagramLabel(handle) }}</span>
</template>
