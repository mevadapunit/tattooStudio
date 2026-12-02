<script setup>
import { MapPin, Plane } from 'lucide-vue-next';
import { fmtDate } from '@/lib/format';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';

/** "Artist is travelling" confirmation shown before booking on a travel day (same step as Blade). */
const open = defineModel('open', { type: Boolean, default: false });
defineProps({ travel: { type: Object, default: null }, message: { type: String, default: null }, busy: Boolean });
const emit = defineEmits(['confirm', 'cancel']);
</script>

<template>
    <Modal v-model:open="open" title="Artist is travelling" :description="message || 'The artist is travelling during the selected date. Your appointment will take place here:'">
        <div v-if="travel" class="flex gap-3 rounded-xl border bg-muted/30 p-4 text-sm">
            <MapPin class="mt-0.5 size-4 shrink-0 text-accent" />
            <div class="min-w-0">
                <p class="font-semibold">{{ travel.destinationName }}</p>
                <p class="text-muted-foreground">{{ [travel.address, travel.addressLine2].filter(Boolean).join(', ') }}</p>
                <p class="text-muted-foreground">{{ [travel.city, travel.state, travel.zipCode].filter(Boolean).join(', ') }}{{ travel.country ? ` · ${travel.country}` : '' }}</p>
                <p class="mt-1 text-xs text-muted-foreground">From {{ fmtDate(travel.startDate) }} to {{ fmtDate(travel.endDate) }}</p>
            </div>
        </div>
        <template #footer>
            <Button variant="outline" :disabled="busy" @click="(open = false), emit('cancel')">Choose another date</Button>
            <Button :loading="busy" loading-text="Booking" @click="emit('confirm')"><Plane /> Yes, book at this location</Button>
        </template>
    </Modal>
</template>
