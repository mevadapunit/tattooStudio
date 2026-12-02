<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { RefreshCcw, ShieldAlert } from 'lucide-vue-next';
import { format } from 'date-fns';
import { api, isApiError } from '@/lib/api';
import { cn } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { useAppointment } from '@/lib/customer/appointment';
import { apptHref, shopToday } from '@/lib/customer/constants';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardFooter from '@/components/ui/CardFooter.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Modal from '@/components/ui/Modal.vue';
import AppointmentNotFound from '@/components/customer/AppointmentNotFound.vue';
import ArtistCard from '@/components/customer/ArtistCard.vue';
import CustomerStatus from '@/components/customer/CustomerStatus.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';
import SlotPicker from '@/components/customer/SlotPicker.vue';
import TravelModal from '@/components/customer/TravelModal.vue';

/** Reschedule: up to two reschedules (legacy gate), notice, slots including the current one. */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const { data: a, error, loading, set } = useAppointment(() => props.id);
const today = shopToday();
const picked = ref(null);
const slots = ref(null);
const agree = ref(false);
const travelOpen = ref(false);
const busy = ref(false);

const current = computed({
    get: () => picked.value ?? { date: a.value?.date && a.value.date >= today ? a.value.date : today, time: null },
    set: (v) => (picked.value = v),
});
const chosen = computed(() => slots.value?.date === current.value.date ? slots.value.slots.find((s) => s.time === current.value.time) : null);
const ready = computed(() => Boolean(chosen.value && !chosen.value.current));
const lastReschedule = computed(() => (a.value?.reschedulesLeft ?? 0) <= 1);
const times = (n) => (n === 1 ? 'once' : n === 2 ? 'twice' : `${n} times`);
const dayLabel = (d, f = 'EEE, MMM d, yyyy') => {
    const [y, m, dd] = d.split('-').map(Number);
    return format(new Date(y, m - 1, dd), f);
};

async function save(travelConfirmed = false) {
    if (!current.value.time) return;
    if (slots.value?.travel && !travelConfirmed) {
        agree.value = false;
        travelOpen.value = true;
        return;
    }
    busy.value = true;
    try {
        const r = await api.post(`/customer/appointments/${encodeURIComponent(a.value.identifier)}/reschedule`, { date: current.value.date, time: current.value.time, travelConfirmed });
        set(r.appointment);
        toast.success(r.message);
        router.push(r.appointment.canPay ? apptHref(a.value.identifier, 'deposit') : apptHref(a.value.identifier));
    } catch (e) {
        if (isApiError(e) && e.meta?.fields?.travelConfirmed) travelOpen.value = true;
        else toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
        busy.value = false;
        agree.value = false;
    }
}
async function confirmTravel() {
    await save(true);
    travelOpen.value = false;
}
</script>

<template>
    <PageSkeleton v-if="loading && !a" />
    <AppointmentNotFound v-else-if="!a" :error="error" />
    <div v-else-if="!a.canReschedule" class="mx-auto max-w-xl">
        <PageHeader :back="{ to: apptHref(a.identifier), label: 'Appointment' }" title="Reschedule" />
        <div class="card">
            <EmptyState :icon="ShieldAlert" title="Reschedule not available" :body="a.rescheduleBlockedReason ?? 'This appointment can\'t be rescheduled.'">
                <template #action><Button variant="outline" :to="apptHref(a.identifier)">View appointment</Button></template>
            </EmptyState>
        </div>
    </div>
    <div v-else class="pb-28 lg:pb-0">
        <PageHeader :back="{ to: apptHref(a.identifier), label: 'Appointment' }" title="Reschedule appointment" :description="`${a.designName ?? 'Appointment'} with ${a.artist?.name ?? 'your artist'}`">
            <template #meta><CustomerStatus :status="a.status" /></template>
        </PageHeader>
        <Alert tone="warning" :title="lastReschedule ? 'This is your last reschedule' : 'Important reschedule notice'" class="mb-6">
            <template v-if="lastReschedule">You have already rescheduled this appointment once. This is the <strong>last</strong> time you can pick a different date, and changing it again may forfeit your deposit, depending on the artist's policy.</template>
            <template v-else>Appointments can be rescheduled up to <strong>{{ times(a.rescheduleLimit) }}</strong>. Rescheduling more than once may put your deposit at risk, depending on the artist's policy.</template>
            Please reschedule at least 48 hours before your appointment.{{ a.status === 'DEPOSIT_VERIFICATION_FAILED' ? " After choosing a new time you'll need to submit your deposit again." : '' }}
        </Alert>

        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <Card class="min-w-0">
                <CardHeader title="Pick a new date & time" description="Your current slot is marked “Current”." />
                <CardBody>
                    <SlotPicker v-model="current" :path="`/customer/appointments/${encodeURIComponent(a.identifier)}/slots`" @slots="(s) => (slots = s)" />
                </CardBody>
            </Card>
            <aside class="space-y-6 lg:sticky lg:top-20 lg:self-start">
                <Card>
                    <CardHeader title="Change summary" />
                    <CardBody class="space-y-3 text-sm">
                        <div class="rounded-xl border bg-muted/30 p-3">
                            <p class="text-xs font-medium text-muted-foreground">Current</p>
                            <p class="font-medium">{{ a.dateLabel ?? 'No date' }}</p>
                            <p class="text-muted-foreground">{{ a.timeLabel }}</p>
                        </div>
                        <div :class="cn('rounded-xl border p-3 transition-colors', ready ? 'border-primary bg-primary-soft/50' : 'border-dashed')">
                            <p class="text-xs font-medium text-muted-foreground">New</p>
                            <template v-if="ready">
                                <p class="font-medium">{{ dayLabel(current.date) }}</p>
                                <p class="text-muted-foreground">{{ chosen.label }} – {{ chosen.endLabel }}</p>
                            </template>
                            <p v-else class="text-muted-foreground">Pick a new slot</p>
                        </div>
                    </CardBody>
                    <CardFooter class="hidden lg:flex">
                        <Button class="w-full" :disabled="!ready" @click="agree = true"><RefreshCcw /> Reschedule now</Button>
                    </CardFooter>
                </Card>
                <ArtistCard :artist="a.artist" />
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-[calc(3.9rem+env(safe-area-inset-bottom))] z-30 border-t bg-background/90 px-4 py-3 backdrop-blur-xl lg:hidden">
            <Button size="lg" class="w-full" :disabled="!ready" @click="agree = true">
                <RefreshCcw /> {{ ready ? `Move to ${dayLabel(current.date, 'MMM d')} · ${chosen.label}` : 'Pick a new slot' }}
            </Button>
        </div>

        <Modal
            :open="agree"
            title="Confirm your reschedule"
            :description="lastReschedule ? 'This is your last reschedule for this appointment. After this, it can\'t be rescheduled again.' : `You can reschedule this appointment up to ${times(a.rescheduleLimit)}. This uses one of them.`"
            @update:open="(v) => !busy && (agree = v)"
        >
            <div v-if="ready" class="flex items-center gap-3 text-sm">
                <div class="flex-1 rounded-lg border p-3 text-muted-foreground line-through decoration-muted-foreground/50">{{ a.dateLabel }}<br />{{ a.timeLabel }}</div>
                <span class="text-muted-foreground">→</span>
                <div class="flex-1 rounded-lg border border-primary bg-primary-soft/50 p-3 font-medium">{{ dayLabel(current.date) }}<br />{{ chosen.label }} – {{ chosen.endLabel }}</div>
            </div>
            <template #footer>
                <Button variant="outline" :disabled="busy" @click="agree = false">Go back</Button>
                <Button :loading="busy" loading-text="Rescheduling" @click="save()">Agree &amp; reschedule</Button>
            </template>
        </Modal>
        <TravelModal v-model:open="travelOpen" :travel="slots?.travel ?? null" :busy="busy" @confirm="confirmTravel" />
    </div>
</template>
