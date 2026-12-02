<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '@/lib/api';
import { usePanelBase } from '@/lib/money';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';
import PaymentForm from '@/components/money/PaymentForm.vue';

/**
 * `/…/payments/new` (walk-in), `?walkInId=` (a walk-in from the walk-ins list, filled in) or
 * `?appointmentId=` (make payment for an appointment; `?appointment=` from old links).
 */
const route = useRoute();
const base = usePanelBase();
const walkIn = ref(null);
const walkInError = ref(false);
const ready = ref(false);
const walkInId = computed(() => route.query.walkInId || null);
const appointmentId = computed(() => String(route.query.appointmentId || route.query.appointment || '') || (walkIn.value?.appointment ? String(walkIn.value.appointment.id) : null) || null);

onMounted(async () => {
    if (walkInId.value && !route.query.appointmentId) {
        walkIn.value = await api.get('/money/payments/walk-in-prefill', { walkInId: walkInId.value }).catch(() => ((walkInError.value = true), null));
    }
    ready.value = true;
});
</script>

<template>
    <MoneyGate>
        <PageHeader
            :back="{ to: `${base}/payments`, label: 'Payments' }"
            :title="appointmentId ? 'Make payment' : 'Walk-in payment'"
            :description="appointmentId ? 'Record the payment for this appointment. The deposit already paid is carried over.' : walkIn ? 'The customer and tattoo details are filled in from the walk-in. Check them and add the amount.' : 'Record a payment from a walk-in customer.'"
        />
        <Alert v-if="walkInError" tone="warning" title="Couldn't load that walk-in" class="mb-4">It may belong to another artist or have been removed. You can still record the payment below.</Alert>
        <PaymentForm v-if="ready" :key="appointmentId ?? walkIn?.walkIn.id ?? 'new'" :appointment-id="appointmentId" :walk-in="appointmentId ? null : walkIn" />
    </MoneyGate>
</template>
