<script setup>
import { CalendarCheck, Clock } from 'lucide-vue-next';
import { apptHref, bookHref } from '@/lib/customer/constants';
import Button from '@/components/ui/Button.vue';

/** Book now / View appointment / Price not provided yet (legacy rules). */
defineProps({ q: { type: Object, required: true }, size: { type: String, default: 'xs' } });
</script>

<template>
    <Button v-if="q.action === 'book'" :size="size" :to="bookHref(q.id)" @click.stop><CalendarCheck /> Book now</Button>
    <Button v-else-if="q.action === 'view' && q.appointment" :size="size" variant="outline" :to="apptHref(q.appointment.identifier)" @click.stop>View appointment</Button>
    <span v-else-if="q.action === 'await'" class="inline-flex items-center gap-1 whitespace-nowrap text-xs text-muted-foreground"><Clock class="size-3.5" /> Price not provided yet</span>
    <span v-else class="text-xs text-muted-foreground">—</span>
</template>
