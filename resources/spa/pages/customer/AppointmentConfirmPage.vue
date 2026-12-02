<script setup>
import { computed, ref } from 'vue';
import { CalendarCheck, Check, CheckCircle2, Wallet } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { cn } from '@/lib/utils';
import { useAppointment } from '@/lib/customer/appointment';
import { apptHref } from '@/lib/customer/constants';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import AppointmentNotFound from '@/components/customer/AppointmentNotFound.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';

/** "Confirm appointment" link from emails: an explicit POST, only from allowed statuses. */
const props = defineProps({ id: { type: String, required: true } });
const { data: a, error, loading, set } = useAppointment(() => props.id);
const busy = ref(false);
const result = ref(null);
const done = computed(() => a.value?.status === 'CONFIRMED' || result.value?.ok);

async function confirm() {
    busy.value = true;
    try {
        const r = await api.post(`/customer/appointments/${encodeURIComponent(a.value.identifier)}/confirm`);
        set(r.appointment);
        result.value = { ok: true, message: r.message };
    } catch (e) {
        result.value = { ok: false, message: isApiError(e) ? e.message : 'Something went wrong. Please try again.' };
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <PageSkeleton v-if="loading && !a" :cards="1" />
    <AppointmentNotFound v-else-if="!a" :error="error" />
    <div v-else class="mx-auto max-w-lg py-4">
        <div class="card animate-rise p-6 text-center sm:p-8">
            <div :class="cn('mx-auto mb-4 grid size-14 place-items-center rounded-full', done ? 'animate-pop bg-success-soft text-success' : 'bg-primary-soft text-primary')">
                <CheckCircle2 v-if="done" class="size-7" />
                <CalendarCheck v-else class="size-7" />
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ done ? "You're confirmed" : 'Confirm your appointment' }}</h1>
            <p class="mt-2 text-sm text-muted-foreground">
                {{ a.designName ?? 'Tattoo' }} with {{ a.artist?.name ?? 'your artist' }}<br />
                {{ a.dateLabel }} · {{ a.timeLabel }} (Pacific)
            </p>
            <Alert v-if="result && !result.ok" tone="warning" class="mt-5 text-left">{{ result.message }}</Alert>
            <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
                <Button v-if="!done && a.canConfirm" size="lg" :loading="busy" loading-text="Confirming" @click="confirm"><Check /> Confirm appointment</Button>
                <Alert v-if="!done && !a.canConfirm && !result" tone="info" class="text-left">
                    {{ a.canPay ? "Please pay your deposit first. You're confirmed once the artist verifies it." : a.status === 'DEPOSIT_SUBMITTED' ? "Your deposit is being verified. You'll be confirmed automatically." : "This appointment can't be confirmed right now." }}
                </Alert>
                <Button size="lg" :variant="done ? 'primary' : 'outline'" :to="apptHref(a.identifier)">View appointment</Button>
                <Button v-if="!done && a.canPay" size="lg" :to="apptHref(a.identifier, 'deposit')"><Wallet /> Pay now</Button>
            </div>
        </div>
    </div>
</template>
