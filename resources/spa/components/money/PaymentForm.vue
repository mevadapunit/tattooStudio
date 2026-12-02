<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { CalendarCheck2, CreditCard, Footprints, Receipt } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { fmtSmart, isoDay } from '@/lib/format';
import { money } from '@/lib/utils';
import { ccFee, consentBlocks, isCard, methodOptions, moneyRole, n, round2, splitShares, usePanelBase } from '@/lib/money';
import { useForm } from '@/composables/useForm';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DatePicker from '@/components/ui/DatePicker.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import SwitchRow from '@/components/ui/SwitchRow.vue';
import Textarea from '@/components/ui/Textarea.vue';
import ArtistPicker from './ArtistPicker.vue';
import ConsentGateModal from './ConsentGateModal.vue';
import ConsentNotice from './ConsentNotice.vue';
import CustomerPicker from './CustomerPicker.vue';
import SumRow from './SumRow.vue';
import WalkInCustomerModal from './WalkInCustomerModal.vue';

/**
 * Walk-in payment and "Make payment" for an appointment (`appointmentId`), or a walk-in handed over
 * from the walk-ins list (`walkIn` prefill). Live split / fee preview uses the server's fee rule.
 */
const props = defineProps({ appointmentId: { type: String, default: null }, walkIn: { type: Object, default: null } });
const emit = defineEmits(['done', 'cancel']);
const router = useRouter();
const base = usePanelBase();
const { multi } = moneyRole();

const artist = ref(props.walkIn?.artist ?? null);
const customer = ref(props.walkIn?.customer ?? null);
const addWalkIn = ref(null);
const gateOpen = ref(false);
const sending = ref(false);
const pf = ref(null);
const pfError = ref(null);
const pfLoading = ref(!!props.appointmentId);
const opts = ref(null);
const placements = ref([]);
const check = ref(null);

const form = useForm({
    design: props.walkIn?.design ?? '',
    price: props.walkIn?.price ? String(props.walkIn.price) : '',
    amount: props.walkIn?.price ? String(props.walkIn.price) : '',
    customerId: props.walkIn?.customer?.id ?? null,
    placementId: props.walkIn?.placementId ? String(props.walkIn.placementId) : '',
    method: '',
    tips: '',
    tipMethod: '',
    notes: '',
    date: isoDay(new Date()),
    sendReceipt: true,
});

const artistId = computed(() => pf.value?.artist?.id ?? (multi ? artist.value?.id : opts.value?.artistId) ?? null);

async function loadPrefill() {
    if (!props.appointmentId) return;
    pfLoading.value = true;
    try {
        pf.value = await api.get('/money/payments/prefill', { appointmentId: props.appointmentId });
        Object.assign(form.values, { customerId: pf.value.customer?.id ?? null, design: pf.value.design ?? '', price: pf.value.price ? String(pf.value.price) : '', placementId: pf.value.placementId ? String(pf.value.placementId) : '', amount: String(pf.value.payable) });
    } catch (e) {
        pfError.value = e;
    } finally {
        pfLoading.value = false;
    }
}
async function loadOptions() {
    if (multi && !artistId.value) {
        opts.value = null;
        if (!placements.value.length) placements.value = (await api.get('/money/payments/options').catch(() => ({ placements: [] }))).placements;
        return;
    }
    opts.value = await api.get('/money/payments/options', { artistId: multi ? artistId.value : undefined });
    placements.value = opts.value.placements;
    if (!form.values.method) form.values.method = opts.value.paymentMethods[0] ?? 'cash';
}
async function loadCheck() {
    check.value = null;
    if (props.appointmentId || !form.values.customerId || (multi && !artistId.value)) return;
    check.value = await api.get('/money/payments/customer-check', { artistId: multi ? artistId.value : undefined, customerId: form.values.customerId }).catch(() => null);
}
onMounted(async () => {
    await loadPrefill();
    await loadOptions();
    loadCheck();
});
watch(artistId, () => loadOptions());
watch(() => form.values.customerId, loadCheck);

const consent = computed(() => (pf.value ? pf.value.consent : check.value?.consent));
const canSend = computed(() => (pf.value ? !!pf.value.customer?.email : !!check.value?.canSend));
const blockedByConsent = computed(() => consentBlocks(consent.value, canSend.value));
const customerEmail = computed(() => pf.value?.customer?.email || customer.value?.email);

const s = computed(() => opts.value);
const deposit = computed(() => pf.value?.depositPaid ?? 0);
const paidTotal = computed(() => round2(deposit.value + n(form.values.amount)));
const split = computed(() => splitShares(paidTotal.value, s.value?.shopPercentage ?? 40));
const fee = computed(() => (s.value && isCard(form.values.method) ? ccFee(n(form.values.amount), s.value) : 0));
const tipFee = computed(() => (s.value && n(form.values.tips) > 0 && isCard(form.values.tipMethod) ? ccFee(n(form.values.tips), s.value) : 0));
const remaining = computed(() => round2(Math.max(n(form.values.price) - paidTotal.value, 0)));
const over = computed(() => n(form.values.price) > 0 && paidTotal.value > n(form.values.price));
const artistPct = computed(() => (paidTotal.value > 0 ? (split.value.artist / paidTotal.value) * 100 : 100 - (s.value?.shopPercentage ?? 40)));

async function sendConsent(ask = true) {
    const name = pf.value ? pf.value.customer?.name : customer.value?.name;
    if (ask && !(await confirmAction({ title: `${consent.value?.sent ? 'Resend' : 'Send'} the consent form${name ? ` to ${name}` : ''}?`, description: 'They get an email with a link to the informed consent & medical form.', confirmLabel: consent.value?.sent ? 'Resend link' : 'Send link', tone: 'primary' }))) return;
    sending.value = true;
    try {
        const r = pf.value
            ? await api.post(`/appointments/${pf.value.appointment.id}/consent`)
            : await api.post('/money/payments/walk-in-consent', { artistId: multi ? artistId.value : undefined, customerId: form.values.customerId, design: form.values.design || undefined, price: n(form.values.price) || undefined, placementId: form.values.placementId || undefined });
        toast.success(r.message || 'Consent email sent.');
        gateOpen.value = false;
        if (pf.value) await loadPrefill();
        else await loadCheck();
    } catch (e) {
        toast.error(e.message || 'Could not send the consent email.');
    } finally {
        sending.value = false;
    }
}

function pickCustomer(c) {
    customer.value = c;
    form.values.customerId = c?.id ?? null;
}
function pickArtist(a) {
    artist.value = a;
    customer.value = null;
    form.values.customerId = null;
    form.values.method = '';
}

const save = form.submit(async (v) => {
    if (multi && !artistId.value) return (form.errors.artistId = 'Choose an artist');
    if (!v.placementId) return (form.errors.placementId = 'Choose a placement');
    if (!pf.value && v.customerId && !check.value) return toast.info("Checking the customer's consent form — try again in a moment.");
    if (blockedByConsent.value) return (gateOpen.value = true);
    const r = await api.post('/money/payments', {
        ...v,
        placementId: Number(v.placementId),
        appointmentId: pf.value?.appointment.id,
        artistId: multi && !pf.value ? artistId.value : undefined,
        tipMethod: n(v.tips) > 0 ? v.tipMethod : null,
    });
    toast.success(r.message, { description: r.receipt === 'no-email' ? 'The customer has no email, so no receipt was sent.' : undefined });
    emit('done', r.id);
    router.push(`${base.value}/payments/${r.id}`);
});

const walkInSummary = computed(() => {
    const w = props.walkIn;
    if (!w) return '';
    const list = (xs) => (xs.length > 1 ? `${xs.slice(0, -1).join(', ')} and ${xs.at(-1)}` : xs[0]);
    const has = [w.customer && 'customer', w.design && 'design', w.price && 'price', w.placementId && 'placement'].filter(Boolean);
    const need = [!w.design && 'design', !w.price && 'price', !w.placementId && 'placement'].filter(Boolean);
    return `Filled in from the walk-in: ${list(has.length ? has : ['nothing yet'])}. Add the ${list([...need, 'amount paid'])}.`;
});
const methodOpts = computed(() => methodOptions(s.value?.paymentMethods));
</script>

<template>
    <div v-if="appointmentId && pfLoading" class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="space-y-5"><Skeleton class="h-16 rounded-xl" /><Skeleton class="h-64 rounded-xl" /><Skeleton class="h-72 rounded-xl" /></div>
        <Skeleton class="h-80 rounded-xl" />
    </div>
    <Alert v-else-if="appointmentId && pfError" tone="danger" title="Appointment not found">It may belong to another artist or have been removed.</Alert>
    <Alert v-else-if="pf?.existingPayment" tone="info" title="This appointment already has a payment">
        {{ pf.existingPayment.due > 0 ? `${money(pf.existingPayment.due)} is still due — record it as an installment.` : 'It is paid in full.' }}
        <div class="mt-2"><Button size="sm" variant="outline" :to="`${base}/payments/${pf.existingPayment.id}`">{{ pf.existingPayment.due > 0 ? 'Add installment' : 'View payment' }}</Button></div>
    </Alert>

    <form v-else class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_300px]" novalidate @submit.prevent="save">
        <div class="min-w-0 space-y-5">
            <div v-if="walkIn && !pf" class="flex items-start gap-3 rounded-xl border bg-primary-soft/40 p-3.5 animate-rise">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-card text-primary shadow-[var(--shadow-card)]"><Footprints class="size-4" /></span>
                <div class="min-w-0 flex-1 text-[13px]">
                    <p class="font-semibold">Walk-in · {{ walkIn.customer?.name ?? 'Customer' }}</p>
                    <p class="text-muted-foreground">{{ [walkIn.artist?.name, walkIn.customer?.phone, walkIn.customer?.email].filter(Boolean).join(' · ') }}</p>
                    <p class="mt-0.5 text-muted-foreground">{{ walkInSummary }}</p>
                </div>
            </div>
            <div v-if="pf" class="flex items-start gap-3 rounded-xl border bg-primary-soft/40 p-3.5 animate-rise">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-card text-primary shadow-[var(--shadow-card)]"><CalendarCheck2 class="size-4" /></span>
                <div class="min-w-0 flex-1 text-[13px]">
                    <div class="flex flex-wrap items-center gap-2">
                        <RouterLink :to="`${base}/appointments/${pf.appointment.id}`" class="font-semibold hover:underline">Appointment #{{ pf.appointment.identifier }}</RouterLink>
                        <StatusBadge v-if="pf.appointment.status" :status="pf.appointment.status" />
                    </div>
                    <p class="text-muted-foreground">{{ pf.customer?.name }} · {{ pf.artist?.name }}<template v-if="pf.appointment.startAt"> · {{ fmtSmart(pf.appointment.startAt) }}</template></p>
                </div>
            </div>
            <Alert v-if="pf?.blocked" tone="danger" title="Can't take a payment">{{ pf.blocked }}</Alert>

            <Card>
                <CardHeader title="Customer & tattoo" />
                <CardBody class="grid gap-4 sm:grid-cols-2">
                    <Field v-if="multi && !pf" v-slot="{ id }" label="Artist" required class="sm:col-span-2" :error="form.errors.artistId">
                        <ArtistPicker :id="id" :model-value="artist?.id ?? null" :invalid="!!form.errors.artistId" @select="pickArtist" />
                    </Field>
                    <Field v-if="!pf" v-slot="{ id }" label="Customer" required class="sm:col-span-2" :error="form.errors.customerId">
                        <CustomerPicker :id="id" :model-value="form.values.customerId" :label="customer?.name" :artist-id="artistId" :disabled="multi && !artistId" :invalid="!!form.errors.customerId" @select="pickCustomer" @create="(q) => (addWalkIn = q)" />
                    </Field>
                    <div v-if="consent && (pf || (customer && check))" class="sm:col-span-2">
                        <ConsentNotice :consent="consent" :can-send="canSend" :sending="sending" @send="sendConsent()" />
                    </div>
                    <Field v-slot="{ id, invalid }" label="Design" required :error="form.errors.design">
                        <Input :id="id" v-model="form.values.design" maxlength="150" placeholder="e.g. Rose sleeve" :invalid="invalid" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Placement" required :error="form.errors.placementId">
                        <Select :id="id" v-model="form.values.placementId" :options="placements.map((p) => ({ value: String(p.value), label: p.label }))" :placeholder="placements.length ? 'Choose placement' : 'Loading…'" :invalid="invalid" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Date" required :error="form.errors.date">
                        <DatePicker :id="id" v-model="form.values.date" :max="new Date()" :invalid="invalid" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Price" required :error="form.errors.price">
                        <Input :id="id" v-model="form.values.price" type="number" step="0.01" min="0" inputmode="decimal" class="tabular" :invalid="invalid"><template #leading>$</template></Input>
                    </Field>
                </CardBody>
            </Card>

            <Card>
                <CardHeader title="Payment" :description="s ? `Accepted: ${s.paymentMethods.length} method${s.paymentMethods.length === 1 ? '' : 's'} · shop ${s.shopPercentage}%` : null" />
                <CardBody class="grid gap-4 sm:grid-cols-2">
                    <Field v-if="deposit > 0" label="Deposit already paid" hint="Recorded as its own entry in the payment history.">
                        <Input :model-value="deposit.toFixed(2)" readonly disabled class="tabular"><template #leading>$</template></Input>
                    </Field>
                    <Field v-slot="{ id, invalid }" :label="deposit > 0 ? 'Paying now' : 'Paid'" required :error="form.errors.amount || (over ? 'Paid can\'t be more than the price' : null)">
                        <Input :id="id" v-model="form.values.amount" type="number" step="0.01" min="0" inputmode="decimal" class="tabular" :invalid="invalid || over"><template #leading>$</template></Input>
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Pay type" required :error="form.errors.method">
                        <Select :id="id" v-model="form.values.method" :options="methodOpts" placeholder="Choose method" :invalid="invalid" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Tips" :error="form.errors.tips">
                        <Input :id="id" v-model="form.values.tips" type="number" step="0.01" min="0" inputmode="decimal" class="tabular" :invalid="invalid"><template #leading>$</template></Input>
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Tip pay type" :error="form.errors.tipMethod">
                        <Select :id="id" v-model="form.values.tipMethod" :options="methodOpts" :placeholder="n(form.values.tips) > 0 ? 'Choose method' : 'No tip'" :invalid="invalid" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Notes" class="sm:col-span-2" :error="form.errors.notes">
                        <Textarea :id="id" v-model="form.values.notes" :maxlength="2000" class="min-h-20" placeholder="Optional" :invalid="invalid" />
                    </Field>
                </CardBody>
            </Card>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-20 lg:self-start">
            <Card>
                <CardHeader title="Summary" />
                <CardBody class="space-y-0.5">
                    <p v-if="!s && multi && !artistId" class="py-2 text-[13px] text-muted-foreground">Choose an artist to see the split.</p>
                    <Skeleton v-else-if="!s" class="h-32" />
                    <template v-else>
                        <SumRow label="Price" :value="money(n(form.values.price))" />
                        <SumRow v-if="deposit > 0" label="Deposit paid" :value="money(deposit)" />
                        <SumRow :label="deposit > 0 ? 'Paying now' : 'Paid'" :value="money(n(form.values.amount))" />
                        <SumRow label="Remaining due" :value="money(remaining)" strong :tone="remaining > 0 ? 'danger' : 'success'" />
                        <div class="my-2 h-px bg-border" />
                        <div class="mb-2 flex h-2 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <span class="h-full bg-[var(--chart-1)] transition-[width] duration-300" :style="{ width: `${artistPct}%` }" />
                            <span class="h-full flex-1 border-l-2 border-card bg-[var(--chart-2)]" />
                        </div>
                        <SumRow label="Shop share" :hint="`${s.shopPercentage}%`" :value="money(split.shop)" />
                        <SumRow label="Artist share" :hint="`${100 - s.shopPercentage}%`" :value="money(split.artist)" />
                        <SumRow v-if="fee > 0" label="Card fee" :hint="`${s.ccFeesPercentage}%`" :value="money(fee)" />
                        <SumRow v-if="n(form.values.tips) > 0" label="Tips (to artist)" :value="money(n(form.values.tips))" />
                        <SumRow v-if="tipFee > 0" label="Tip card fee" :value="money(tipFee)" />
                        <p v-if="isCard(form.values.method) && s.ccFees !== '2' && s.ccFees !== '3'" class="pt-1 text-xs text-muted-foreground">Card fees are paid by the shop for this artist.</p>
                    </template>
                </CardBody>
            </Card>
            <Card>
                <CardBody class="space-y-3">
                    <SwitchRow v-model="form.values.sendReceipt" title="Email receipt" :description="customerEmail ? 'Invoice + aftercare PDF to the customer' : 'Customer has no email on file'" :disabled="!customerEmail" />
                    <Button type="submit" class="w-full" size="lg" :loading="form.busy" loading-text="Saving payment" :disabled="!!pf?.blocked || over"><Receipt /> Save payment {{ n(form.values.amount) > 0 ? money(n(form.values.amount)) : '' }}</Button>
                    <Button type="button" variant="ghost" class="w-full" :disabled="form.busy" :to="`${base}/payments`">Cancel</Button>
                    <p v-if="isCard(form.values.method)" class="flex items-start gap-1.5 text-xs text-muted-foreground"><CreditCard class="mt-0.5 size-3.5 shrink-0" /> Card payments stay pending until the shop reimburses the artist.</p>
                </CardBody>
            </Card>
        </aside>

        <ConsentGateModal v-model:open="gateOpen" :sending="sending" @send="sendConsent(false)" />
        <WalkInCustomerModal :initial="addWalkIn" :artist-id="multi ? artistId : null" @close="addWalkIn = null" @created="pickCustomer" />
    </form>
</template>
