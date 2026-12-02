<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { AlertTriangle, XCircle } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { money } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { confirmAction } from '@/lib/confirm';
import { useAppointment, within48h } from '@/lib/customer/appointment';
import { apptHref } from '@/lib/customer/constants';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardFooter from '@/components/ui/CardFooter.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Field from '@/components/ui/Field.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppointmentNotFound from '@/components/customer/AppointmentNotFound.vue';
import CustomerStatus from '@/components/customer/CustomerStatus.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';
import PolicyCard from '@/components/customer/PolicyCard.vue';
import SummaryRow from '@/components/customer/SummaryRow.vue';

/** Cancel: immediate, both parties notified; policy shown. */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const { data: a, error, loading, set } = useAppointment(() => props.id);
const reason = ref('');
const paid = computed(() => (a.value?.depositPaid ?? 0) > 0 && a.value?.status !== 'DEPOSIT_VERIFICATION_FAILED');

async function cancel() {
    const ok = await confirmAction({
        title: 'Cancel this appointment?',
        description: "The artist will be notified and the slot released. This can't be undone.",
        confirmLabel: 'Yes, cancel it',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        const r = await api.post(`/customer/appointments/${encodeURIComponent(a.value.identifier)}/cancel`, { reason: reason.value });
        set(r.appointment);
        toast.success(r.message);
        router.push(apptHref(a.value.identifier));
    } catch (e) {
        toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
    }
}
</script>

<template>
    <PageSkeleton v-if="loading && !a" />
    <AppointmentNotFound v-else-if="!a" :error="error" />
    <div v-else-if="!a.canCancel" class="mx-auto max-w-xl">
        <PageHeader :back="{ to: apptHref(a.identifier), label: 'Appointment' }" title="Cancel appointment" />
        <div class="card">
            <EmptyState
                :icon="XCircle"
                :title="a.status === 'CANCELLED' || a.status === 'CANCELLATION_REQUESTED' ? 'Already cancelled' : a.status?.startsWith('REFUND') ? 'Appointment closed' : 'Can\'t cancel'"
                :body="a.status === 'CANCELLED' ? 'This appointment was cancelled.' : a.status?.startsWith('REFUND') ? 'A refund has been processed for this appointment.' : 'This appointment has already taken place.'"
            >
                <template #action><Button variant="outline" :to="apptHref(a.identifier)">View appointment</Button></template>
            </EmptyState>
        </div>
    </div>
    <div v-else class="mx-auto max-w-3xl">
        <PageHeader :back="{ to: apptHref(a.identifier), label: 'Appointment' }" title="Cancel appointment" :description="`#${a.identifier}`">
            <template #meta><CustomerStatus :status="a.status" /></template>
        </PageHeader>
        <div class="grid gap-6 md:grid-cols-[1fr_300px]">
            <div class="space-y-6">
                <Alert v-if="within48h(a)" tone="warning" title="Less than 48 hours to go">Cancelling this close to your appointment may forfeit your deposit.</Alert>
                <Card>
                    <CardHeader title="You're about to cancel" />
                    <CardBody class="space-y-4">
                        <div class="divide-y rounded-xl border px-4">
                            <SummaryRow label="Design" :value="a.designName ?? '—'" />
                            <SummaryRow label="Artist" :value="a.artist?.name ?? '—'" />
                            <SummaryRow label="Date" :value="a.dateLabel ?? '—'" />
                            <SummaryRow label="Time" :value="a.timeLabel ?? '—'" />
                            <SummaryRow v-if="a.deposit > 0" label="Deposit" :value="paid ? `${money(a.depositPaid)} paid` : 'Not paid'" />
                        </div>
                        <p v-if="paid" class="text-[13px] text-muted-foreground">The artist has the discretion to refund your deposit. If a refund is issued, allow 5–7 business days.</p>
                        <Field label="Reason (optional)" hint="Shared with the artist.">
                            <template #default="{ id: fid }"><Textarea :id="fid" v-model="reason" :maxlength="500" class="min-h-20" placeholder="Let the artist know why" /></template>
                        </Field>
                    </CardBody>
                    <CardFooter class="flex-col-reverse gap-2 sm:flex-row">
                        <Button variant="outline" class="w-full sm:w-auto" :to="apptHref(a.identifier)">Keep appointment</Button>
                        <Button v-if="a.canReschedule" variant="ghost" class="w-full sm:w-auto" :to="apptHref(a.identifier, 'reschedule')">Reschedule instead</Button>
                        <Button variant="danger" class="w-full sm:w-auto" @click="cancel"><AlertTriangle /> Cancel appointment</Button>
                    </CardFooter>
                </Card>
            </div>
            <PolicyCard />
        </div>
    </div>
</template>
