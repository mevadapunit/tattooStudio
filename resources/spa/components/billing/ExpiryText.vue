<script setup>
import { fmtDate } from '@/lib/format';

defineProps({ date: { type: String, default: null }, expired: Boolean, prefix: { type: String, default: 'Expires' } });
</script>

<template>
    <span v-if="!date" class="text-muted-foreground">No expiry</span>
    <span v-else :class="['tabular', expired ? 'font-medium text-danger' : 'text-muted-foreground']">{{ expired ? 'Expired' : prefix }} {{ fmtDate(date) }}</span>
</template>
