<script setup>
import { computed, ref, watch } from 'vue';
import { ArrowLeft, ArrowRight, CalendarDays, Check, MailCheck, Send, Tablet, UserPlus, UserRound } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtSmart } from '@/lib/format';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import { fieldProps, usePanel } from '@/lib/quotes';
import { useForm } from '@/composables/useForm';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import ConsentBadge from '@/components/quotes/ConsentBadge.vue';

/**
 * New walk-in (Blade "Send Walk-In Medical Form"): enter the client's email → if they already have
 * an upcoming appointment with a pending form, send the form for that appointment; otherwise a
 * walk-in is created (customer by email + walk-in quote) and the consent form link is emailed.
 */
const { base, multiArtist } = usePanel();
const STEPS = [
    { label: 'Customer', icon: UserRound },
    { label: 'Consent form', icon: Tablet },
    { label: 'Done', icon: Check },
];
const step = ref(0);
const opts = useRequest(() => api.get('/walk-ins/options'));
const artists = computed(() => (opts.data.value?.artists ?? []).map((a) => ({ value: String(a.id), label: a.name })));

const form = useForm({ email: '', name: '', artistId: '' });
const v = form.values;
watch(() => v.email, (val) => {
    const lower = (val ?? '').toLowerCase();
    if (lower !== val) v.email = lower;
    delete form.errors.email;
});
watch(artists, (list) => {
    if (!v.artistId && list.length === 1) v.artistId = list[0].value;
});

const appointments = ref([]);
const result = ref(null);
const sendingFor = ref(null);

const next = form.submit(async () => {
    const email = v.email.trim();
    if (!email) return (form.errors.email = 'Please enter an email address.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return (form.errors.email = 'Please enter a valid email address.');
    if (multiArtist.value && !v.artistId) return (form.errors.artistId = 'Choose the artist.');
    const res = await api.get('/walk-ins/appointments', { email, artistId: v.artistId || undefined });
    appointments.value = res.data ?? [];
    step.value = 1;
});

const create = form.submit(async () => {
    const res = await api.post('/walk-ins', { email: v.email.trim(), name: v.name.trim() || null, artistId: v.artistId || null });
    toast.success(res.message);
    result.value = { email: v.email.trim(), appointment: null, message: res.message };
    step.value = 2;
});

async function sendForAppointment(a) {
    sendingFor.value = a.id;
    try {
        const res = await api.post('/consent/send', { quoteId: a.quoteId, appointmentId: a.identifier });
        toast.success('Medical form link sent successfully.');
        result.value = { email: v.email.trim(), appointment: a, message: res.message };
        step.value = 2;
    } catch (e) {
        toast.error(e.message);
    } finally {
        sendingFor.value = null;
    }
}
function restart() {
    form.reset();
    if (artists.value.length === 1) v.artistId = artists.value[0].value;
    appointments.value = [];
    result.value = null;
    step.value = 0;
}
</script>

<template>
    <div class="mx-auto max-w-2xl pb-10">
        <PageHeader :back="{ to: `${base}/walk-ins`, label: 'Walk-ins' }" title="New walk-in" description="Email the client the tattoo informed consent & medical history form." />

        <ol class="mb-6 grid grid-cols-3 gap-2" aria-label="Walk-in steps">
            <li v-for="(s, i) in STEPS" :key="s.label" :aria-current="i === step ? 'step' : undefined">
                <div
                    :class="cn('flex items-center gap-2 rounded-xl border px-3 py-2.5 text-[13px] font-medium transition-colors', i === step ? 'border-primary/40 bg-primary-soft text-primary' : i < step ? 'text-success' : 'text-muted-foreground')"
                >
                    <span :class="cn('grid size-6 shrink-0 place-items-center rounded-full text-xs', i < step ? 'bg-success-soft' : i === step ? 'bg-card' : 'bg-muted')">
                        <Check v-if="i < step" class="size-3.5" />
                        <template v-else>{{ i + 1 }}</template>
                    </span>
                    <span class="truncate">{{ s.label }}</span>
                </div>
            </li>
        </ol>

        <!-- 1. Customer -->
        <Card v-if="step === 0" class="animate-rise">
            <CardBody>
                <form novalidate class="space-y-4" @submit.prevent="next">
                    <Field v-if="multiArtist" label="Artist" required :error="form.errors.artistId">
                        <template #default="p"><NativeSelect v-bind="fieldProps(p)" v-model="v.artistId" :options="artists" placeholder="Select artist" /></template>
                    </Field>
                    <Field label="Client email" required :error="form.errors.email" hint="The consent & medical history form link goes to this address.">
                        <template #default="p"><Input v-bind="fieldProps(p)" v-model="v.email" type="email" inputmode="email" autocomplete="off" placeholder="abc@gmail.com" autofocus /></template>
                    </Field>
                    <Field label="Name (optional)" hint="Used when this email is new to TattooMe.">
                        <template #default="p"><Input v-bind="fieldProps(p)" v-model="v.name" autocomplete="off" /></template>
                    </Field>
                    <div class="flex justify-end border-t pt-4">
                        <Button type="submit" size="lg" :loading="form.busy" loading-text="Checking">Continue <ArrowRight /></Button>
                    </div>
                </form>
            </CardBody>
        </Card>

        <!-- 2. Consent form -->
        <div v-else-if="step === 1" class="animate-rise space-y-4">
            <template v-if="appointments.length">
                <Alert tone="info" title="This client has upcoming appointments with a pending medical form">Send the form for one of them, or start a separate walk-in.</Alert>
                <Card>
                    <ul class="divide-y">
                        <li v-for="a in appointments" :key="a.id" class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                            <CalendarDays class="hidden size-5 shrink-0 text-muted-foreground sm:block" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium">{{ a.designName || 'Appointment' }}</p>
                                <p class="tabular text-xs text-muted-foreground">#{{ a.identifier }} · {{ fmtSmart(a.startAt) }}<template v-if="multiArtist && a.artist"> · {{ a.artist.name }}</template></p>
                            </div>
                            <ConsentBadge :state="a.consentState" />
                            <Button size="sm" :loading="sendingFor === a.id" loading-text="Sending" @click="sendForAppointment(a)"><Send /> Send link</Button>
                        </li>
                    </ul>
                </Card>
            </template>
            <Card>
                <CardBody class="space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary-soft text-primary"><Send class="size-5" /></span>
                        <div class="min-w-0">
                            <p class="font-semibold">{{ appointments.length ? 'Or start a new walk-in' : 'Send the consent form' }}</p>
                            <p class="mt-0.5 text-[13px] text-muted-foreground">
                                <span class="font-medium text-foreground">{{ v.email }}</span> gets an email with the tattoo informed consent &amp; medical history form. The walk-in shows up in your list straight away.
                            </p>
                        </div>
                    </div>
                    <Alert v-if="form.errors.email" tone="danger">{{ form.errors.email }}</Alert>
                    <div class="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-between">
                        <Button variant="outline" @click="step = 0"><ArrowLeft /> Back</Button>
                        <Button size="lg" :loading="form.busy" loading-text="Sending" @click="create"><Send /> Send consent form</Button>
                    </div>
                </CardBody>
            </Card>
        </div>

        <!-- 3. Done -->
        <Card v-else class="animate-rise">
            <CardBody class="py-10 text-center">
                <div class="mx-auto mb-4 grid size-16 animate-pop place-items-center rounded-full bg-success-soft text-success"><MailCheck class="size-8" /></div>
                <h2 class="text-xl font-semibold tracking-tight">Form sent</h2>
                <p class="mt-2 text-sm text-muted-foreground">
                    The consent &amp; medical history form went to <span class="font-medium text-foreground">{{ result?.email }}</span>
                    <template v-if="result?.appointment"> for appointment #{{ result.appointment.identifier }}</template>.
                </p>
                <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
                    <Button size="lg" @click="restart"><UserPlus /> Next walk-in</Button>
                    <Button size="lg" variant="outline" :to="`${base}/walk-ins`">Back to walk-ins</Button>
                </div>
            </CardBody>
        </Card>
    </div>
</template>
