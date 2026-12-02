<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { CalendarCheck2, Copy, Info, Pencil } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { useForm } from '@/composables/useForm';
import { BUDGETS, COLORS, SIZES, TIMEFRAMES, changed, opts, panel, shopNow } from '@/lib/appointments';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DateInput from '@/components/ui/DateInput.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Loader from '@/components/ui/Loader.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import Sheet from '@/components/ui/Sheet.vue';
import SwitchRow from '@/components/ui/SwitchRow.vue';
import Textarea from '@/components/ui/Textarea.vue';
import CustomerPicker from './CustomerPicker.vue';
import PlacementPicker from './PlacementPicker.vue';
import SlotPicker from './SlotPicker.vue';

/**
 * New / copy / edit appointment (the Blade calendar's Create, Copy and Edit modals).
 *  - create: optional initialDate / initialTime / artistId (calendar click)
 *  - copy:   sourceId → same customer and design, new date + slot; a deposit entered here is recorded as paid
 *  - edit:   sourceId → every field; the booking becomes "Rescheduled" and both sides are emailed
 */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({
    mode: { type: String, default: 'create' },
    sourceId: { type: Number, default: null },
    initialDate: { type: String, default: null },
    initialTime: { type: String, default: null },
    artistId: { type: Number, default: null },
});
const emit = defineEmits(['saved']);

const p = panel();
const today = shopNow().day;
const blank = {
    artistId: '',
    designName: '',
    size: '',
    color: '',
    whenGetTattooed: '',
    budget: '',
    placement: '',
    description: '',
    date: today,
    time: '',
    estimateTime: '1',
    depositRequired: true,
    depositAmount: '',
    totalQuote: '',
    paymentMethod: 'Zelle',
    transactionId: '',
};
const form = useForm(blank);
const customer = ref(null);
const source = ref(null);
const loadingSource = ref(false);
const options = ref({ artists: null, paymentMethods: ['Zelle'], placements: [] });

const artistNum = computed(() => (p.multiArtist ? Number(form.values.artistId) || null : null));
const needArtist = computed(() => p.multiArtist && !artistNum.value);
const title = computed(() => ({ create: 'New appointment', copy: 'Copy appointment', edit: 'Edit appointment' })[props.mode]);

async function loadOptions() {
    try {
        options.value = await api.get('/appointments/form-options', { artistId: artistNum.value ?? undefined });
        if (!options.value.paymentMethods.includes(form.values.paymentMethod)) form.values.paymentMethod = options.value.paymentMethods[0] ?? 'Zelle';
    } catch {
        /* the form still works with the defaults */
    }
}

let quiet = false;
async function reset() {
    quiet = true;
    form.reset(blank);
    customer.value = null;
    source.value = null;
    form.values.artistId = props.artistId ? String(props.artistId) : '';
    if (props.initialDate && props.initialDate >= today) form.values.date = props.initialDate;
    if (props.initialTime) form.values.time = props.initialTime;

    if (props.sourceId && props.mode !== 'create') {
        loadingSource.value = true;
        try {
            const a = await api.get(`/appointments/${props.sourceId}`);
            source.value = a;
            const q = a.quote ?? {};
            customer.value = a.customer;
            const startDay = a.day && a.day >= today ? a.day : today;
            Object.assign(form.values, {
                artistId: a.artist ? String(a.artist.id) : '',
                designName: a.designName ?? '',
                size: q.size ?? '',
                color: q.color ?? '',
                whenGetTattooed: q.whenGetTattooed ?? '',
                budget: q.budget ?? '',
                placement: q.placement ?? '',
                description: q.description ?? '',
                date: props.mode === 'edit' ? startDay : today,
                time: props.mode === 'edit' && a.day === startDay && a.startAt ? a.startAt.slice(11, 16) : '',
                estimateTime: String(q.estimateTime || a.durationHours || 1),
                depositRequired: a.depositRequired,
                depositAmount: a.depositAmount != null ? String(a.depositAmount) : '',
                totalQuote: a.totalQuote != null ? String(a.totalQuote) : '',
                // A combined "Zelle, Cash" keeps its first method; copies never reuse the transaction id.
                paymentMethod: (a.paymentMethod ?? 'Zelle').split(',')[0].trim() || 'Zelle',
                transactionId: props.mode === 'edit' ? (a.transactionId ?? '') : '',
            });
        } catch (e) {
            toast.error(e.message || "Couldn't load the appointment");
            open.value = false;
        } finally {
            loadingSource.value = false;
        }
    }
    await nextTick();
    quiet = false;
    loadOptions();
}

watch(open, (v) => v && reset(), { immediate: true });
// Admin / sales picked another artist: their slots and payment methods.
watch(() => form.values.artistId, () => {
    if (quiet || !open.value) return;
    form.values.time = '';
    loadOptions();
});

const duration = computed(() => Number(form.values.estimateTime) || 0);
const remaining = computed(() => Math.max(0, Number(form.values.totalQuote || 0) - (form.values.depositRequired ? Number(form.values.depositAmount || 0) : 0)));
const paymentOptions = computed(() => opts(options.value.paymentMethods ?? ['Zelle'], form.values.paymentMethod));

const submit = form.submit(async (v) => {
    if (!customer.value) {
        form.errors.customerId = 'Choose a customer.';
        return;
    }
    const body = {
        ...v,
        artistId: artistNum.value ?? undefined,
        customerId: customer.value.id,
        depositRequired: v.depositRequired ? 'Yes' : 'No',
        depositAmount: v.depositRequired ? v.depositAmount || 0 : 0,
    };
    const res =
        props.mode === 'edit'
            ? await api.put(`/appointments/${props.sourceId}`, body)
            : props.mode === 'copy'
              ? await api.post(`/appointments/${props.sourceId}/copy`, body)
              : await api.post('/appointments', body);
    toast.success(res.message);
    changed();
    emit('saved', res.appointment?.id ?? props.sourceId);
    open.value = false;
});
</script>

<template>
    <Sheet v-model:open="open" wide :title="title" :description="mode === 'copy' ? 'Same customer and design — pick a new date and time.' : mode === 'edit' ? 'Change any detail. The booking is marked rescheduled and the customer and artist are emailed.' : 'Book a customer into an open slot. They get a confirmation email right away.'">
        <Loader v-if="loadingSource" class="py-16" />
        <form v-else id="appointment-form" class="space-y-7" novalidate @submit.prevent="submit">
            <div v-if="mode !== 'create'" class="flex flex-wrap items-center gap-2">
                <Badge tone="info"><component :is="mode === 'copy' ? Copy : Pencil" class="size-3" /> {{ mode === 'copy' ? 'Copy' : 'Edit' }} of #{{ source?.identifier }}</Badge>
            </div>
            <Alert v-if="source && (source.quoteDeleted || !source.quote)" tone="info">{{ source.quoteDeleted ? 'The original quote was deleted — its details are not available.' : 'The original quote details are not available.' }}</Alert>

            <Field v-if="p.multiArtist" v-slot="{ id, invalid }" label="Artist" required :error="form.errors.artistId">
                <NativeSelect :id="id" v-model="form.values.artistId" :invalid="invalid" placeholder="Choose an artist" :options="(options.artists ?? []).map((a) => ({ value: String(a.id), label: a.name }))" :disabled="mode === 'copy'" />
            </Field>

            <section class="space-y-4">
                <h3 class="text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Customer & design</h3>
                <Field v-slot="{ id, invalid }" label="Customer" required :error="form.errors.customerId" :hint="mode === 'create' ? 'Customers who quoted, booked or were added by you.' : null">
                    <CustomerPicker :id="id" v-model="customer" :invalid="invalid" :locked="mode !== 'create'" :disabled="needArtist" @update:model-value="form.errors.customerId = undefined" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Design name" required :error="form.errors.designName">
                    <Input :id="id" v-model="form.values.designName" :invalid="invalid" maxlength="255" placeholder="e.g. Koi fish half sleeve" />
                </Field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="{ id, invalid }" label="Size" required :error="form.errors.size">
                        <NativeSelect :id="id" v-model="form.values.size" :invalid="invalid" placeholder="Select size" :options="opts(SIZES, form.values.size)" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Color style" required :error="form.errors.color">
                        <NativeSelect :id="id" v-model="form.values.color" :invalid="invalid" placeholder="Select color style" :options="opts(COLORS, form.values.color)" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="When to get tattooed" required :error="form.errors.whenGetTattooed">
                        <NativeSelect :id="id" v-model="form.values.whenGetTattooed" :invalid="invalid" placeholder="Select time frame" :options="opts(TIMEFRAMES, form.values.whenGetTattooed)" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Budget" required :error="form.errors.budget">
                        <NativeSelect :id="id" v-model="form.values.budget" :invalid="invalid" placeholder="Select budget range" :options="opts(BUDGETS, form.values.budget)" />
                    </Field>
                </div>
                <Field v-slot="{ id, invalid }" label="Placement" required :error="form.errors.placement">
                    <PlacementPicker :id="id" v-model="form.values.placement" :invalid="invalid" :options="options.placements" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Description" required :error="form.errors.description">
                    <Textarea :id="id" v-model="form.values.description" :invalid="invalid" :maxlength="5000" rows="3" class="min-h-20" placeholder="Style, references, anything the session needs" />
                </Field>
            </section>

            <section class="space-y-4">
                <h3 class="text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Date & time</h3>
                <div class="grid gap-4 sm:grid-cols-[1fr_10rem]">
                    <Field v-slot="{ id, invalid }" label="Date" required :error="form.errors.date">
                        <DateInput :id="id" v-model="form.values.date" :invalid="invalid" :min="today" @update:model-value="form.values.time = ''" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Duration (hours)" required :error="form.errors.estimateTime">
                        <Input :id="id" v-model="form.values.estimateTime" :invalid="invalid" type="number" inputmode="decimal" min="0.5" max="24" step="0.5" />
                    </Field>
                </div>
                <Field label="Start time" required :error="form.errors.time">
                    <SlotPicker v-model="form.values.time" :date="form.values.date" :duration="duration" :artist-id="artistNum" :exclude-id="mode === 'edit' ? sourceId : null" :need-artist="needArtist" :invalid="Boolean(form.errors.time)" />
                </Field>
            </section>

            <section class="space-y-4">
                <h3 class="text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Price & deposit</h3>
                <Field v-slot="{ id, invalid }" label="Total quote amount" required :error="form.errors.totalQuote">
                    <Input :id="id" v-model="form.values.totalQuote" :invalid="invalid" type="number" inputmode="decimal" min="0" step="0.01">
                        <template #leading><span class="text-sm">$</span></template>
                    </Input>
                </Field>
                <div class="rounded-xl border px-4">
                    <SwitchRow v-model="form.values.depositRequired" title="Deposit required" description="Turn off when the customer pays everything on the day." />
                </div>
                <div v-if="form.values.depositRequired" class="grid animate-rise gap-4 rounded-xl border bg-muted/30 p-4 sm:grid-cols-2">
                    <Field v-slot="{ id, invalid }" label="Deposit amount" :error="form.errors.depositAmount">
                        <Input :id="id" v-model="form.values.depositAmount" :invalid="invalid" type="number" inputmode="decimal" min="0" step="0.01">
                            <template #leading><span class="text-sm">$</span></template>
                        </Input>
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Payment method" :error="form.errors.paymentMethod">
                        <NativeSelect :id="id" v-model="form.values.paymentMethod" :invalid="invalid" :placeholder="null" :options="paymentOptions" />
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Transaction ID" :error="form.errors.transactionId" hint="Optional reference from Zelle, Venmo, card terminal…" class="sm:col-span-2">
                        <Input :id="id" v-model="form.values.transactionId" :invalid="invalid" placeholder="Transaction ID…" />
                    </Field>
                    <p v-if="mode === 'copy' && Number(form.values.depositAmount) > 0" class="flex items-start gap-2 text-[13px] text-muted-foreground sm:col-span-2">
                        <Info class="mt-0.5 size-3.5 shrink-0" /> The deposit is recorded in payments right away.
                    </p>
                </div>
                <div class="flex items-center justify-between rounded-lg bg-muted/40 px-3 py-2.5 text-[13px]">
                    <span class="text-muted-foreground">Remaining after deposit</span>
                    <span class="tabular font-semibold">{{ money(remaining) }}</span>
                </div>
            </section>
        </form>

        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
            <Button type="submit" form="appointment-form" :loading="form.busy" :loading-text="mode === 'edit' ? 'Saving' : 'Booking'" :disabled="loadingSource || needArtist">
                <CalendarCheck2 /> {{ mode === 'edit' ? 'Save changes' : mode === 'copy' ? 'Book copy' : 'Book appointment' }}
            </Button>
        </template>
    </Sheet>
</template>
