<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { format } from 'date-fns';
import { CalendarCheck, Clock, Info, Wallet } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { money } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { useRequest } from '@/composables/useRequest';
import { apptHref, shopToday } from '@/lib/customer/constants';
import PageHeader from '@/components/data/PageHeader.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ArtistCard from '@/components/customer/ArtistCard.vue';
import BookingJourney from '@/components/customer/BookingJourney.vue';
import CustomerStatus from '@/components/customer/CustomerStatus.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';
import PolicyCard from '@/components/customer/PolicyCard.vue';
import PriceTag from '@/components/customer/PriceTag.vue';
import SlotPicker from '@/components/customer/SlotPicker.vue';
import SummaryRow from '@/components/customer/SummaryRow.vue';
import TravelModal from '@/components/customer/TravelModal.vue';

/** Book an appointment for a priced quote: artist, quote summary, price, deposit, date + slot. */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const r = useRequest(() => api.get(`/customer/quotes/${encodeURIComponent(props.id)}/booking`), { deps: () => props.id });
const quote = computed(() => r.data.value?.quote);
const slot = ref({ date: shopToday(), time: null });
const slots = ref(null);
const travelOpen = ref(false);
const busy = ref(false);
const chosen = computed(() => (slots.value?.date === slot.value.date ? slots.value.slots.find((s) => s.time === slot.value.time) : null));
const dayLabel = (d, f) => {
    const [y, m, dd] = d.split('-').map(Number);
    return format(new Date(y, m - 1, dd), f);
};

async function book(travelConfirmed = false) {
    if (!slot.value.time) return toast.error('Pick a time slot first.');
    if (slots.value?.travel && !travelConfirmed) return (travelOpen.value = true);
    busy.value = true;
    try {
        const res = await api.post(`/customer/quotes/${quote.value.id}/book`, { date: slot.value.date, time: slot.value.time, travelConfirmed });
        toast.success(res.message);
        router.push(res.depositRequired ? `${apptHref(res.identifier, 'deposit')}?booked=1` : `${apptHref(res.identifier)}?booked=1`);
    } catch (e) {
        if (isApiError(e) && e.meta?.fields?.travelConfirmed) travelOpen.value = true;
        else {
            toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
            if (isApiError(e) && e.meta?.fields?.time) slot.value = { ...slot.value, time: null };
        }
        busy.value = false;
    }
}
async function confirmTravel() {
    await book(true);
    travelOpen.value = false;
}
</script>

<template>
    <PageSkeleton v-if="r.loading.value && !r.data.value" />
    <div v-else-if="!quote" class="card">
        <EmptyState :title="r.error.value?.status === 404 ? 'Quote not found' : 'Couldn\'t load this quote'">
            <template #action><Button variant="outline" to="/account/quotes">Back to my quotes</Button></template>
        </EmptyState>
    </div>

    <div v-else-if="!r.data.value.canBook" class="mx-auto max-w-2xl">
        <PageHeader :back="{ to: '/account/quotes', label: 'My quotes' }" :title="quote.designName ?? 'Book appointment'" />
        <div class="card">
            <EmptyState v-if="quote.appointment?.status === 'BOOKED_DEPOSIT_REQUIRED'" :icon="Wallet" title="Your time is held" body="Pay the deposit to turn it into a booked appointment.">
                <template #action><Button :to="apptHref(quote.appointment.identifier, 'deposit')">Pay deposit</Button></template>
            </EmptyState>
            <EmptyState v-else-if="quote.appointment" :icon="CalendarCheck" title="Appointment already booked" body="You already have an appointment for this quote.">
                <template #action><Button :to="apptHref(quote.appointment.identifier)">View appointment</Button></template>
            </EmptyState>
            <EmptyState v-else-if="quote.status === 'REQUESTED'" :icon="Clock" title="Price not provided yet" body="You can book as soon as the artist sends you a price. We'll email you." />
            <EmptyState v-else title="This quote can't be booked" body="It was cancelled or closed. Request a new quote from the artist." />
        </div>
    </div>

    <div v-else class="pb-28 lg:pb-0">
        <PageHeader :back="{ to: '/account/quotes', label: 'My quotes' }" title="Book your appointment" :description="`${quote.designName ?? 'Tattoo'} with ${quote.artist?.name ?? 'your artist'}`">
            <template #meta><CustomerStatus :status="quote.status" short /></template>
        </PageHeader>
        <BookingJourney
            :journey="{
                step: 'time',
                noDeposit: !(quote.deposit > 0),
                hint: quote.deposit > 0 ? `Tap a day, then a time to hold it. Then pay the ${money(quote.deposit)} deposit to book it.` : 'Tap a day, then a time. No deposit needed: you\'re booked straight away.',
            }"
        />
        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0 space-y-6">
                <Card>
                    <CardHeader title="Pick a date & time" description="Only times the artist is free are shown." />
                    <CardBody><SlotPicker v-model="slot" :path="`/customer/quotes/${quote.id}/slots`" @slots="(s) => (slots = s)" /></CardBody>
                </Card>
                <Card>
                    <CardHeader title="Quote summary" />
                    <CardBody class="grid gap-x-6 gap-y-1 sm:grid-cols-2">
                        <SummaryRow label="Design" :value="quote.designName ?? '—'" />
                        <SummaryRow label="Size" :value="quote.size?.split(' - ')[0] ?? '—'" />
                        <SummaryRow label="Color" :value="quote.color ?? '—'" />
                        <SummaryRow label="Placement" :value="quote.placement ?? '—'" />
                        <SummaryRow label="Session length" :value="quote.estimateHours ? `${quote.estimateHours} h` : '—'" />
                        <SummaryRow label="Quoted"><PriceTag :price="quote.price" :original="quote.originalPrice" :discounted="quote.discounted" /></SummaryRow>
                        <p v-if="quote.discounted && quote.discountedUntil" class="text-xs text-accent sm:col-span-2">Discounted price offered until {{ fmtDate(quote.discountedUntil) }}.</p>
                    </CardBody>
                </Card>
                <PolicyCard class="hidden lg:block" />
            </div>
            <aside class="space-y-6 lg:sticky lg:top-20 lg:self-start">
                <ArtistCard :artist="quote.artist" />
                <Card>
                    <CardHeader title="Booking summary" />
                    <CardBody class="divide-y py-2">
                        <SummaryRow label="Date" :value="dayLabel(slot.date, 'EEE, MMM d, yyyy')" />
                        <SummaryRow label="Time">
                            <template v-if="chosen">{{ chosen.label }} – {{ chosen.endLabel }}</template>
                            <span v-else class="text-muted-foreground">Pick a slot</span>
                        </SummaryRow>
                        <SummaryRow v-if="slots?.travel" label="Location" :value="`${slots.travel.destinationName}, ${slots.travel.city}`" />
                        <SummaryRow label="Price" strong><PriceTag :price="quote.price" :original="quote.originalPrice" :discounted="quote.discounted" /></SummaryRow>
                    </CardBody>
                    <div v-if="quote.deposit > 0 && quote.price" class="mx-5 mb-4 flex gap-3 rounded-xl bg-warning-soft p-3 text-[13px]">
                        <Wallet class="mt-0.5 size-4 shrink-0 text-warning" />
                        <p>Picking a time holds it for you. Pay the <strong class="tabular">{{ money(quote.deposit) }}</strong> deposit next to book it; it's deducted from your quoted amount.</p>
                    </div>
                    <div v-else class="mx-5 mb-4 flex gap-3 rounded-xl bg-success-soft p-3 text-[13px]">
                        <Info class="mt-0.5 size-4 shrink-0 text-success" />
                        <p>No deposit needed. Your appointment is confirmed right away.</p>
                    </div>
                    <div class="hidden px-5 pb-5 lg:block">
                        <Button size="lg" class="w-full" :loading="busy" :loading-text="quote.deposit > 0 ? 'Holding' : 'Booking'" :disabled="!slot.time" @click="book()">
                            <CalendarCheck /> {{ quote.deposit > 0 ? 'Hold this time & pay deposit' : 'Book now' }}
                        </Button>
                        <p v-if="quote.deposit > 0" class="mt-2 text-center text-xs text-muted-foreground">Your appointment is booked once the deposit is paid.</p>
                    </div>
                </Card>
                <PolicyCard compact class="lg:hidden" />
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-[calc(3.9rem+env(safe-area-inset-bottom))] z-30 border-t bg-background/90 px-4 py-3 backdrop-blur-xl lg:hidden">
            <div class="flex items-center gap-3">
                <div class="min-w-0 flex-1 text-sm">
                    <p class="truncate font-semibold">{{ chosen ? `${dayLabel(slot.date, 'EEE, MMM d')} · ${chosen.label}` : 'Pick a time' }}</p>
                    <p class="tabular text-xs text-muted-foreground">{{ money(quote.price) }}{{ quote.deposit > 0 ? ` · ${money(quote.deposit)} deposit` : '' }}</p>
                </div>
                <Button size="lg" :loading="busy" :loading-text="quote.deposit > 0 ? 'Holding' : 'Booking'" :disabled="!slot.time" @click="book()">{{ quote.deposit > 0 ? 'Hold & pay deposit' : 'Book now' }}</Button>
            </div>
        </div>
        <TravelModal v-model:open="travelOpen" :travel="slots?.travel ?? null" :busy="busy" @confirm="confirmTravel" />
    </div>
</template>
