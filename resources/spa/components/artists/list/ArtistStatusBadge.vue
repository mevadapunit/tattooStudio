<script setup>
import Badge from '@/components/ui/Badge.vue';

/** Artist account state (tattoome-next ArtistStatusBadge). a: { isActive, accountHold, artistVerified } */
defineProps({ a: { type: Object, required: true } });
</script>

<template>
    <Badge v-if="!a.isActive" tone="danger" dot>Blocked</Badge>
    <Badge v-else-if="a.accountHold" tone="warning" dot>On hold</Badge>
    <Badge v-else-if="!a.artistVerified" tone="neutral" dot>Agreement pending</Badge>
    <Badge v-else tone="success" dot>Active</Badge>
</template>
