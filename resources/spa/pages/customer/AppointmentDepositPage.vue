<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Camera, Check, CheckCircle2, Copy, Wallet } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { cn, money } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { apptJourney } from '@/lib/customer/journey';
import { useAppointment } from '@/lib/customer/appointment';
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
import Input from '@/components/ui/Input.vue';
import Spinner from '@/components/ui/Spinner.vue';
import AppointmentNotFound from '@/components/customer/AppointmentNotFound.vue';
import ArtistCard from '@/components/customer/ArtistCard.vue';
import BookingJourney from '@/components/customer/BookingJourney.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';
import PolicyCard from '@/components/customer/PolicyCard.vue';
import SummaryRow from '@/components/customer/SummaryRow.vue';

/** Pay the deposit straight to the artist (Zelle, PayPal…), then a receipt photo or confirmation number. */
const props = defineProps({ id: { type: String, required: true } });
const route = useRoute();
const router = useRouter();
const justBooked = computed(() => route.query.booked === '1');
const { data: a, error, loading, set } = useAppointment(() => props.id);

const method = ref(null);
const txn = ref('');
const typeNumber = ref(false);
const errors = ref({});
const busy = ref(false);
const uploading = ref(false);
const receiptVer = ref(0);
const copied = ref(null);

const artistName = computed(() => a.value?.artist?.name ?? 'the artist');
const p = computed(() => a.value?.payment ?? { methods: [] });
const chosen = computed(() => method.value ?? p.value.methods[0] ?? 'Zelle');
const balance = computed(() => Math.max(0, (a.value?.totalQuote ?? 0) - (a.value?.deposit ?? 0)));
const receiptSrc = computed(() => api.url(`/customer/appointments/${encodeURIComponent(a.value.identifier)}/deposit/receipt`, { v: receiptVer.value }));
const phoneLabel = (v) => {
    const d = String(v ?? '').replace(/\D/g, '');
    return d.length === 10 ? `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}` : v;
};

async function copy(value, label) {
    try {
        await navigator.clipboard.writeText(value);
        copied.value = value;
        toast.success(`${label} copied`);
        setTimeout(() => (copied.value = null), 1500);
    } catch {
        toast.error(`Couldn't copy the ${label.toLowerCase()}`);
    }
}

async function uploadReceipt(e) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    uploading.value = true;
    try {
        await api.upload(`/customer/appointments/${encodeURIComponent(a.value.identifier)}/deposit/receipt`, { receipt: file });
        receiptVer.value += 1;
        errors.value = { ...errors.value, transactionId: undefined };
        set({ ...a.value, hasReceipt: true });
        toast.success('Receipt photo added');
    } catch (err) {
        toast.error(isApiError(err) ? err.message : 'Upload failed. Please try again.');
    } finally {
        uploading.value = false;
    }
}

async function submit() {
    const errs = {};
    if (!chosen.value) errs.paymentMethod = 'Choose how you paid';
    if (!a.value.hasReceipt && txn.value.trim().length < 3) errs.transactionId = 'Add a photo of your receipt, or type the confirmation number';
    errors.value = errs;
    if (Object.keys(errs).length) return;
    busy.value = true;
    try {
        const r = await api.post(`/customer/appointments/${encodeURIComponent(a.value.identifier)}/deposit`, { paymentMethod: chosen.value, transactionId: txn.value.trim() });
        set(r.appointment);
        toast.success(r.message);
        router.push(apptHref(a.value.identifier));
    } catch (err) {
        if (isApiError(err)) errors.value = { ...err.fields, ...(err.meta?.fields ?? {}) };
        toast.error(isApiError(err) ? err.message : 'Something went wrong. Please try again.');
        busy.value = false;
    }
}
</script>

<template>
    <PageSkeleton v-if="loading && !a" />
    <AppointmentNotFound v-else-if="!a" :error="error" />

    <div v-else-if="!a.canPay" class="mx-auto max-w-2xl">
        <PageHeader :back="{ to: apptHref(a.identifier), label: 'Appointment' }" title="Deposit" />
        <BookingJourney :journey="apptJourney(a, artistName)" />
        <div class="card">
            <EmptyState
                v-if="a.status === 'DEPOSIT_SUBMITTED'"
                :icon="CheckCircle2"
                title="Payment sent to the artist"
                :body="`${artistName} is checking your ${a.paymentMethod ?? ''} payment${a.transactionId ? ` (${a.transactionId})` : ''}. This usually takes less than a day, and we'll email you when it's confirmed.`"
            >
                <template #action><Button :to="apptHref(a.identifier)">View appointment</Button></template>
            </EmptyState>
            <EmptyState v-else-if="a.deposit > 0 && ['DEPOSIT_VERIFIED', 'CONFIRMED', 'RESCHEDULED'].includes(a.status)" :icon="CheckCircle2" title="Deposit already paid" body="You're all set.">
                <template #action><Button :to="apptHref(a.identifier)">View appointment</Button></template>
            </EmptyState>
            <EmptyState v-else :icon="Wallet" title="No deposit due" body="There's nothing to pay for this appointment right now.">
                <template #action><Button variant="outline" :to="apptHref(a.identifier)">View appointment</Button></template>
            </EmptyState>
        </div>
    </div>

    <div v-else class="pb-6">
        <Alert v-if="justBooked" tone="success" title="Your time is held!" class="mb-4">Pay the deposit below to lock it in.</Alert>
        <PageHeader :back="{ to: apptHref(a.identifier), label: 'Appointment' }" title="Pay your deposit" :description="`${a.designName ?? 'Appointment'} · ${a.dateLabel ?? ''} ${a.timeLabel ? `· ${a.timeLabel}` : ''}`" />
        <BookingJourney :journey="apptJourney(a, artistName)" />
        <Alert v-if="a.status === 'DEPOSIT_VERIFICATION_FAILED'" tone="danger" title="Your last payment couldn't be found" class="mb-6">
            {{ a.reason ? `${artistName}'s note: “${a.reason}”. ` : '' }}Check the amount, then send it again.
        </Alert>

        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0 space-y-6">
                <div class="flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-primary-soft to-accent-soft px-5 py-4">
                    <div>
                        <p class="text-sm font-medium">Deposit to hold your time</p>
                        <p class="text-xs text-muted-foreground">Taken off your tattoo price</p>
                    </div>
                    <span class="tabular text-3xl font-bold tracking-tight">{{ money(a.deposit) }}</span>
                </div>

                <Card>
                    <form method="post" novalidate @submit.prevent="submit">
                        <CardBody class="space-y-7">
                            <div class="flex gap-3">
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground">1</span>
                                <div class="min-w-0 flex-1 space-y-3">
                                    <p class="pt-0.5 font-semibold">Send {{ money(a.deposit) }} to {{ artistName }}</p>
                                    <div role="radiogroup" aria-label="Payment app" class="flex flex-wrap gap-2">
                                        <button
                                            v-for="m in p.methods"
                                            :key="m"
                                            type="button"
                                            role="radio"
                                            :aria-checked="chosen === m"
                                            :class="cn('inline-flex h-10 items-center gap-1.5 rounded-full border px-4 text-sm font-medium transition-all', chosen === m ? 'border-primary bg-primary-soft text-primary ring-2 ring-primary/15' : 'bg-card hover:border-foreground/25')"
                                            @click="method = m"
                                        >
                                            {{ m }}
                                        </button>
                                    </div>
                                    <p v-if="errors.paymentMethod" class="text-xs text-danger">{{ errors.paymentMethod }}</p>
                                    <div v-if="chosen === 'Zelle' && p.zelle" class="flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-center">
                                        <div class="min-w-0 flex-1 space-y-1 text-sm">
                                            <p class="text-muted-foreground">Open your banking app, choose Zelle, and send to:</p>
                                            <p v-for="[label, value, name] in [['Email', p.zelle.email, 'Zelle email'], ['Phone', p.zelle.phone, 'Zelle phone']].filter(([, v]) => v)" :key="label" class="flex flex-wrap items-center gap-1">
                                                {{ label }}:
                                                <button type="button" class="group inline-flex max-w-full items-center gap-1.5 rounded-md px-1 py-0.5 text-left font-medium hover:bg-muted" :aria-label="`Copy ${name}`" @click="copy(value, name)">
                                                    <span class="break-all">{{ value }}</span>
                                                    <Check v-if="copied === value" class="size-3.5 shrink-0 text-success" />
                                                    <Copy v-else class="size-3.5 shrink-0 text-muted-foreground opacity-60 group-hover:opacity-100" />
                                                </button>
                                            </p>
                                        </div>
                                        <figure v-if="p.zelle.qrCodeUrl" class="self-center text-center">
                                            <img :src="p.zelle.qrCodeUrl" alt="Zelle QR code" class="size-32 rounded-lg border bg-white object-contain p-1" />
                                            <figcaption class="mt-1 text-[11px] text-muted-foreground">Or scan with your bank app</figcaption>
                                        </figure>
                                    </div>
                                    <div v-else-if="chosen === 'PayPal' && p.paypal" class="rounded-xl border p-4 text-sm">
                                        <p class="text-muted-foreground">Open PayPal and send to:</p>
                                        <p class="flex flex-wrap items-center gap-1">
                                            <button type="button" class="group inline-flex max-w-full items-center gap-1.5 rounded-md px-1 py-0.5 text-left font-medium hover:bg-muted" aria-label="Copy PayPal name" @click="copy(p.paypal.name, 'PayPal name')">
                                                <span class="break-all">{{ p.paypal.name }}</span>
                                                <Check v-if="copied === p.paypal.name" class="size-3.5 shrink-0 text-success" />
                                                <Copy v-else class="size-3.5 shrink-0 text-muted-foreground opacity-60 group-hover:opacity-100" />
                                            </button>
                                        </p>
                                    </div>
                                    <p v-else class="rounded-xl border border-dashed p-4 text-sm text-muted-foreground">
                                        Ask {{ artistName }} for their {{ chosen }} details{{ a.artist?.phone ? ` (${phoneLabel(a.artist.phone)})` : '' }}, then send {{ money(a.deposit) }}.
                                    </p>
                                </div>
                            </div>

                            <div class="flex gap-3">
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground">2</span>
                                <div class="min-w-0 flex-1 space-y-3">
                                    <p class="pt-0.5 font-semibold">Show us you paid</p>
                                    <div v-if="a.hasReceipt" class="flex items-center gap-3 rounded-xl border border-success/40 bg-success-soft p-3">
                                        <img :src="receiptSrc" alt="Your receipt" class="size-16 rounded-lg border bg-white object-cover" />
                                        <div class="min-w-0 flex-1 text-sm">
                                            <p class="flex items-center gap-1 font-medium text-success"><CheckCircle2 class="size-4" /> Receipt photo added</p>
                                            <label class="cursor-pointer text-xs font-medium text-primary hover:underline">
                                                Change photo
                                                <input type="file" accept="image/*" class="sr-only" @change="uploadReceipt" />
                                            </label>
                                        </div>
                                    </div>
                                    <label
                                        v-else
                                        :class="cn('flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 border-dashed p-6 text-center transition-colors hover:border-primary hover:bg-primary-soft/40', errors.transactionId && !typeNumber ? 'border-danger' : 'border-border')"
                                    >
                                        <Spinner v-if="uploading" />
                                        <Camera v-else class="size-8 text-primary" />
                                        <span class="font-semibold">{{ uploading ? 'Adding your photo…' : 'Add a photo or screenshot of your receipt' }}</span>
                                        <span class="text-xs text-muted-foreground">The payment confirmation screen in your app is perfect.</span>
                                        <input type="file" accept="image/*" class="sr-only" :disabled="uploading" @change="uploadReceipt" />
                                    </label>
                                    <Field v-if="typeNumber || txn" label="Confirmation number" :error="errors.transactionId" hint="Find it in your banking or payment app after sending.">
                                        <template #default="{ id: fid, invalid }"><Input :id="fid" v-model="txn" :invalid="invalid" maxlength="120" autocomplete="off" placeholder="e.g. ZL1234567890" /></template>
                                    </Field>
                                    <template v-else>
                                        <p v-if="errors.transactionId" class="text-xs text-danger">{{ errors.transactionId }}</p>
                                        <button type="button" class="text-sm font-medium text-primary hover:underline" @click="typeNumber = true">
                                            {{ a.hasReceipt ? 'Also add the confirmation number (optional)' : 'No photo? Type the confirmation number instead' }}
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </CardBody>
                        <CardFooter>
                            <Button type="submit" size="lg" :loading="busy" loading-text="Sending" :disabled="uploading" class="w-full"><Check /> I've paid. Send it to {{ artistName }}</Button>
                        </CardFooter>
                    </form>
                </Card>
            </div>
            <aside class="space-y-6">
                <ArtistCard :artist="a.artist" />
                <Card>
                    <CardHeader title="Payment summary" />
                    <CardBody class="divide-y py-2">
                        <SummaryRow label="Tattoo price" :value="money(a.totalQuote)" />
                        <SummaryRow label="Deposit now" :value="money(a.deposit)" strong />
                        <SummaryRow label="Pay on the day" :value="money(balance)" />
                    </CardBody>
                </Card>
                <PolicyCard compact />
            </aside>
        </div>
    </div>
</template>
