<script setup>
import { computed, ref } from 'vue';
import { useRoute } from 'vue-router';
import { CalendarCheck, CalendarPlus, MapPin, PartyPopper, RefreshCcw, Search, Wallet, XCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { money } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { apptJourney } from '@/lib/customer/journey';
import { isClosed, useAppointment } from '@/lib/customer/appointment';
import { apptHref, quoteHref } from '@/lib/customer/constants';
import { downloadFile } from '@/lib/customer/download';
import { useLookups } from '@/lib/customer/options';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardFooter from '@/components/ui/CardFooter.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import AppointmentNotFound from '@/components/customer/AppointmentNotFound.vue';
import ArtistCard from '@/components/customer/ArtistCard.vue';
import BodyMap from '@/components/customer/BodyMap.vue';
import BookingJourney from '@/components/customer/BookingJourney.vue';
import CustomerStatus from '@/components/customer/CustomerStatus.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';
import PolicyCard from '@/components/customer/PolicyCard.vue';
import SummaryRow from '@/components/customer/SummaryRow.vue';
import Timeline from '@/components/customer/Timeline.vue';

/** Booking details: timeline, artist, details, payment summary, actions. */
const props = defineProps({ id: { type: String, required: true } });
const route = useRoute();
const justBooked = computed(() => route.query.booked === '1');
const { data: a, error, loading } = useAppointment(() => props.id);
const lookups = useLookups();
const closed = computed(() => a.value && isClosed(a.value));
const balance = computed(() => (a.value?.totalQuote != null ? Math.max(0, a.value.totalQuote - (a.value.depositPaid ?? 0)) : null));
const depositState = computed(() => {
    const v = a.value;
    if (!v) return null;
    if (v.status === 'DEPOSIT_SUBMITTED') return ['Verifying', 'bg-primary-soft text-primary'];
    if (v.status === 'DEPOSIT_VERIFICATION_FAILED') return ['Rejected', 'bg-danger-soft text-danger'];
    if (v.canPay) return ['Due', 'bg-warning-soft text-warning'];
    if (['DEPOSIT_VERIFIED', 'CONFIRMED', 'RESCHEDULED'].includes(v.status)) return ['Paid', 'bg-success-soft text-success'];
    return null;
});
const details = computed(() => {
    const v = a.value;
    return [
        { label: 'Date', value: v.dateLabel },
        { label: 'Time', value: v.timeLabel ? `${v.timeLabel} (Pacific)` : null },
        { label: 'Session length', value: v.durationHours ? `${v.durationHours} h` : null },
        { label: 'Appointment ID', value: `#${v.identifier}` },
        ...(v.oldDateLabel ? [{ label: 'Previously', value: `${v.oldDateLabel} · ${v.oldTimeLabel ?? ''}` }] : []),
        { label: 'Reschedules used', value: `${v.rescheduleCount} of ${v.rescheduleLimit}` },
        { label: 'Location', full: true, value: v.travelLocation || v.artist?.address || [v.artist?.city, v.artist?.state].filter(Boolean).join(', ') || null },
        ...(v.status === 'CANCELLED' && v.reason ? [{ label: 'Cancellation note', value: v.reason, full: true }] : []),
    ];
});
const downloading = ref(false);
async function addToCalendar() {
    downloading.value = true;
    try {
        await downloadFile(api.url(`/customer/appointments/${encodeURIComponent(a.value.identifier)}/ics`), `appointment-${a.value.identifier}.ics`);
    } catch (e) {
        toast.error(e instanceof Error ? e.message : 'Download failed');
    } finally {
        downloading.value = false;
    }
}
</script>

<template>
    <PageSkeleton v-if="loading && !a" :cards="3" />
    <AppointmentNotFound v-else-if="!a" :error="error" />
    <div v-else>
        <div v-if="justBooked" class="mb-6 flex animate-rise items-center gap-4 overflow-hidden rounded-2xl border border-success/30 bg-gradient-to-r from-success-soft to-primary-soft p-5">
            <div class="grid size-12 shrink-0 animate-pop place-items-center rounded-full bg-card text-success shadow-sm"><PartyPopper class="size-6" /></div>
            <div>
                <p class="font-semibold">{{ a.canPay ? 'Your time is held!' : "You're booked!" }}</p>
                <p class="text-sm text-muted-foreground">{{ a.canPay ? "Pay the deposit to book it. Until then it isn't a booked appointment." : "We've emailed you the details." }}</p>
            </div>
        </div>

        <PageHeader :back="{ to: '/account/appointments', label: 'Appointments' }" :title="a.designName || 'Appointment'">
            <template #description><span class="tabular">#{{ a.identifier }}</span></template>
            <template #meta><CustomerStatus :status="a.status" :held-expired="a.heldExpired" /></template>
            <template #actions>
                <Button v-if="a.startAt && !closed" variant="outline" size="sm" :loading="downloading" loading-text="Preparing" @click="addToCalendar"><CalendarPlus /> Add to calendar</Button>
                <Button v-if="a.canPay" size="sm" :to="apptHref(a.identifier, 'deposit')"><Wallet /> Pay now</Button>
            </template>
        </PageHeader>
        <BookingJourney v-if="!closed" :journey="apptJourney(a, a.artist?.name)" />

        <Alert v-if="a.status === 'DEPOSIT_VERIFICATION_FAILED'" tone="danger" title="Your deposit couldn't be verified" class="mb-6">
            {{ a.reason ? `Artist's note: “${a.reason}”. ` : '' }}Please check the transaction and submit it again, or pick a new time.
            <template v-if="a.canPay" #action><Button size="sm" :to="apptHref(a.identifier, 'deposit')"><Wallet /> Pay now</Button></template>
        </Alert>
        <Alert v-if="a.canConfirm" tone="info" title="Please confirm your appointment" class="mb-6">
            Let the artist know you're coming.
            <template #action><Button size="sm" :to="apptHref(a.identifier, 'confirm')">Confirm</Button></template>
        </Alert>

        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0 space-y-6">
                <Card>
                    <CardHeader title="What happens next?" />
                    <CardBody><Timeline :steps="a.timeline" /></CardBody>
                </Card>
                <Card>
                    <CardHeader title="Appointment details" />
                    <CardBody>
                        <DescriptionList :items="details">
                            <template #value-Location="{ item }">
                                <span v-if="a.travelLocation" class="inline-flex items-start gap-1.5"><MapPin class="mt-0.5 size-3.5 shrink-0 text-accent" /> {{ a.travelLocation }} <span class="text-xs text-muted-foreground">(travel location)</span></span>
                                <template v-else>{{ item.value || '—' }}</template>
                            </template>
                        </DescriptionList>
                    </CardBody>
                </Card>
                <Card v-if="a.quote">
                    <CardHeader title="Tattoo details">
                        <template #actions><Button variant="ghost" size="sm" :to="quoteHref(a.quote.id)">View quote</Button></template>
                    </CardHeader>
                    <CardBody class="grid gap-6 sm:grid-cols-[1fr_auto]">
                        <DescriptionList
                            :items="[
                                { label: 'Size', value: a.quote.size },
                                { label: 'Color', value: a.quote.color },
                                { label: 'Placement', value: a.quote.placement },
                                { label: 'Timeframe', value: a.quote.whenGetTattooed },
                                { label: 'Description', value: a.quote.description, full: true },
                            ]"
                        >
                            <template #value-Description="{ item }"><span class="whitespace-pre-line">{{ item.value || '—' }}</span></template>
                        </DescriptionList>
                        <div class="flex gap-4 sm:flex-col">
                            <a v-if="a.quote.referenceImageUrl" :href="a.quote.referenceImageUrl" target="_blank" rel="noopener" class="block size-28 overflow-hidden rounded-xl border bg-muted">
                                <img :src="a.quote.referenceImageUrl" alt="Reference" class="size-full object-cover" />
                            </a>
                            <BodyMap v-if="a.quote.frontBackView" :model-value="a.quote.frontBackView" read-only :mappings="lookups?.bodyPlacements ?? []" class="w-28 [&_p]:text-xs" />
                        </div>
                    </CardBody>
                </Card>
            </div>

            <aside class="space-y-6">
                <ArtistCard :artist="a.artist" />
                <Card>
                    <CardHeader title="Payment summary" />
                    <CardBody class="divide-y py-2">
                        <SummaryRow label="Quoted amount" :value="money(a.totalQuote)" strong />
                        <SummaryRow v-if="a.deposit > 0" label="Deposit">
                            <span class="inline-flex items-center gap-2">
                                {{ money(a.deposit) }}
                                <span v-if="depositState" :class="['rounded px-1.5 text-[11px] font-medium', depositState[1]]">{{ depositState[0] }}</span>
                            </span>
                        </SummaryRow>
                        <SummaryRow v-if="a.transactionId" label="Transaction"><span class="break-all text-xs">{{ a.paymentMethod }} · {{ a.transactionId }}</span></SummaryRow>
                        <SummaryRow v-if="balance != null && !closed" label="Due at your session" :value="money(balance)" />
                    </CardBody>
                    <CardFooter v-if="a.canPay">
                        <Button :to="apptHref(a.identifier, 'deposit')"><Wallet /> Pay now</Button>
                    </CardFooter>
                </Card>
                <Alert v-if="a.status === 'DEPOSIT_SUBMITTED'" tone="info" title="Stay tuned">
                    The artist usually verifies deposits within 24–48 hours. We'll email you when it's confirmed.
                </Alert>
                <Card v-if="!closed">
                    <CardHeader title="Need to change plans?" />
                    <CardBody class="space-y-2">
                        <Button v-if="a.canConfirm" class="w-full" :to="apptHref(a.identifier, 'confirm')"><CalendarCheck /> Confirm appointment</Button>
                        <Button v-if="a.canReschedule" variant="outline" class="w-full" :to="apptHref(a.identifier, 'reschedule')"><RefreshCcw /> Reschedule</Button>
                        <Button v-else variant="outline" class="w-full" disabled><RefreshCcw /> Reschedule</Button>
                        <p v-if="!a.canReschedule && a.rescheduleBlockedReason" class="text-xs text-muted-foreground">{{ a.rescheduleBlockedReason }}</p>
                        <Button v-if="a.canCancel" variant="ghost" class="w-full text-danger hover:bg-danger-soft" :to="apptHref(a.identifier, 'cancel')"><XCircle /> Cancel appointment</Button>
                    </CardBody>
                </Card>
                <Button v-else variant="outline" class="w-full" to="/account/artists"><Search /> Browse artists</Button>
                <PolicyCard compact />
            </aside>
        </div>
    </div>
</template>
