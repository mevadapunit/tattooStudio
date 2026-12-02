<script setup>
import { DAYS, fmtClock } from '@/lib/artists/options';

/** Read-only weekly hours (detail page). */
defineProps({ hours: { type: Object, required: true } });
</script>

<template>
    <ul class="divide-y rounded-xl border text-sm">
        <li v-for="d in DAYS" :key="d.key" class="flex items-center justify-between px-3.5 py-2">
            <span class="font-medium">{{ d.label }}</span>
            <span v-if="hours[d.key]?.closed" class="text-muted-foreground">Closed</span>
            <span v-else class="tabular">{{ fmtClock(hours[d.key]?.from) }} – {{ fmtClock(hours[d.key]?.to) }}</span>
        </li>
    </ul>
</template>
