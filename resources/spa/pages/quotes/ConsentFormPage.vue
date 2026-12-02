<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { AlertTriangle, CheckCircle2, ChevronDown, FileSignature, Lock, ShieldCheck } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { attachPlaces } from '@/lib/quotes/places';
import { fieldProps } from '@/lib/quotes';
import { FIELD } from '@/components/ui/fieldClass';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import DateInput from '@/components/ui/DateInput.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';
import SignaturePad from '@/components/quotes/SignaturePad.vue';

/**
 * Public Tattoo Informed Consent & Medical History form from the emailed, signed link
 * (/consent/<token>). `legacy` = an old /consent/{user}/{artist}/{quote} link (always expired);
 * `done` = the thank-you page.
 */
const props = defineProps({ token: String, legacy: Boolean, userId: String, artistId: String, dbid: String, done: Boolean });

const ctx = ref(null);
const loadErr = ref(null);
const finished = ref(props.done);
const path = computed(() => (props.legacy ? `/consent-form/${props.userId}/${props.artistId}/${props.dbid}` : `/consent-form/${props.token}`));

const f = reactive({
    consent: false,
    answers: {},
    conditions: [],
    note: '',
    name: '',
    birthdate: '',
    phone: '',
    address: '',
    address2: '',
    country: '',
    state: '',
    city: '',
    zipcode: '',
    sigMode: 'digital',
    digital: '',
    sigFile: null,
    front: null,
    back: null,
});
const errors = reactive({});
const busy = ref(false);
const progress = ref(null);
const legalOpen = ref(false);
const addressEl = ref(null);

async function load() {
    if (props.done) return;
    try {
        const res = await api.get(path.value);
        if (res.state !== 'ok') {
            loadErr.value = res;
            return;
        }
        ctx.value = res;
        f.name = res.prefill?.name ?? '';
        f.phone = res.prefill?.phone ?? '';
        res.questions.forEach((q) => (f.answers[q.key] = q.default ? '1' : '0'));
        await nextTick();
        attachPlaces(addressEl.value, res.mapsKey, (a) => Object.assign(f, a));
    } catch (e) {
        loadErr.value = { title: 'Something went wrong.', message: isApiError(e) ? e.message : 'Please get in touch with us.' };
    }
}
load();

/** Answers that need an explanation: "No" to good health, "Yes" to the rest, any condition. */
const flagged = computed(() => {
    if (!ctx.value) return false;
    return ctx.value.questions.some((q) => (q.key === 'general_good_health' ? f.answers[q.key] === '0' : f.answers[q.key] === '1')) || f.conditions.length > 0;
});
const maxBirth = computed(() => {
    const d = new Date();
    d.setFullYear(d.getFullYear() - 18);
    return d.toISOString().slice(0, 10);
});
watch(() => f.note, () => delete errors.note);
watch(() => f.birthdate, () => delete errors.birthdate);

function validate() {
    Object.keys(errors).forEach((k) => delete errors[k]);
    if (!f.consent) errors.consent = 'You must acknowledge this consent to continue.';
    if (flagged.value && !f.note.trim()) errors.note = 'Explanation is required when any medical condition is selected.';
    if (!f.name.trim()) errors.name = 'Enter your name.';
    if (!f.birthdate) errors.birthdate = 'Enter your birth date.';
    else if (f.birthdate > maxBirth.value) errors.birthdate = 'You must be at least 18 years old.';
    if (!f.phone.trim()) errors.phone = 'Enter your phone number.';
    if (!f.address.trim()) errors.address = 'Enter your address.';
    if (f.sigMode === 'digital' && !f.digital) errors.signature = 'Please draw your digital signature before submitting.';
    if (f.sigMode === 'file' && !f.sigFile) errors.signature = 'Please upload a signature file before submitting.';
    if (!f.front) errors.drivingLicenceFront = "Add a photo of the front of your driver's licence.";
    if (!f.back) errors.drivingLicenceBack = "Add a photo of the back of your driver's licence.";
    return !Object.keys(errors).length;
}

async function submit() {
    if (busy.value) return;
    if (!validate()) {
        await nextTick();
        document.querySelector('[data-error="true"], [role="alert"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }
    const fd = new FormData();
    fd.append('consent', '1');
    for (const [k, v] of Object.entries(f.answers)) fd.append(k, v);
    f.conditions.forEach((k) => fd.append(k, '1'));
    for (const k of ['note', 'name', 'birthdate', 'phone', 'address', 'address2', 'country', 'state', 'city', 'zipcode']) fd.append(k, f[k] ?? '');
    if (f.sigMode === 'file') fd.append('signature', f.sigFile);
    else fd.append('digitalSignature', f.digital);
    fd.append('drivingLicenceFront', f.front);
    fd.append('drivingLicenceBack', f.back);

    busy.value = true;
    progress.value = 0;
    try {
        await api.upload(path.value, fd, (p) => (progress.value = p));
        finished.value = true;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (e) {
        if (isApiError(e) && Object.keys(e.fields).length) {
            for (const [k, msg] of Object.entries(e.fields)) errors[k] = msg;
            await nextTick();
            document.querySelector('[role="alert"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (isApiError(e) && e.code === 'CLOSED') {
            loadErr.value = { title: e.message, message: 'Please use the latest link from your email, or ask your artist to send a new one.' };
        } else {
            errors.submit = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
        }
    } finally {
        busy.value = false;
        progress.value = null;
    }
}
const field = (key) => ({ 'data-error': Boolean(errors[key]) });
const clearErr = (key) => delete errors[key];
function setSigMode(v) {
    f.sigMode = v;
    clearErr('signature');
}
</script>

<template>
    <!-- Thank you / closed link -->
    <div v-if="finished || loadErr" class="mx-auto max-w-md animate-rise py-10 text-center">
        <div :class="['mx-auto grid size-16 place-items-center rounded-full', finished || loadErr?.submitted ? 'bg-success-soft text-success' : 'bg-warning-soft text-warning']">
            <CheckCircle2 v-if="finished || loadErr?.submitted" class="size-8" />
            <AlertTriangle v-else class="size-8" />
        </div>
        <h1 class="mt-5 text-2xl font-semibold tracking-tight">{{ finished ? 'Thank you, we received your form!' : loadErr.title }}</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            {{ finished ? "Your artist has your consent and medical history. We've emailed you a copy for your records. We'll be in touch shortly!" : loadErr.message }}
        </p>
    </div>

    <div v-else-if="!ctx" class="space-y-4" aria-busy="true">
        <Skeleton class="mx-auto h-8 w-80 max-w-full" />
        <Skeleton class="h-48 rounded-xl" />
        <Skeleton class="h-96 rounded-xl" />
    </div>

    <form v-else method="post" novalidate class="space-y-5" @submit.prevent="submit">
        <div class="text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-primary">Before your session</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">Tattoo informed consent &amp; medical history</h1>
            <p class="mt-2 text-sm font-medium">{{ ctx.artist.name }}</p>
            <p v-if="ctx.artist.address" class="mt-0.5 text-[13px] text-muted-foreground">{{ ctx.artist.address }}</p>
            <p v-if="ctx.designName" class="mt-1 text-[13px] text-muted-foreground">Design: {{ ctx.designName }}</p>
        </div>

        <Card class="animate-page">
            <CardHeader title="Release & acknowledgement" description="Please read before continuing.">
                <template #actions><ShieldCheck class="size-4 text-muted-foreground" /></template>
            </CardHeader>
            <CardBody class="space-y-4">
                <div :class="['relative space-y-3 overflow-hidden text-[13px] leading-relaxed text-muted-foreground transition-[max-height] duration-500', legalOpen ? 'max-h-[4000px]' : 'max-h-44']">
                    <p v-for="(p, i) in ctx.legal" :key="i">{{ p }}</p>
                    <Alert tone="warning"><strong>{{ ctx.fdaNotice }}</strong></Alert>
                    <p><strong class="text-foreground">Sterilization &amp; infection control.</strong> {{ ctx.sterilization }}</p>
                    <div v-if="!legalOpen" class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-card to-transparent" />
                </div>
                <Button variant="ghost" size="sm" @click="legalOpen = !legalOpen">
                    <ChevronDown :class="['transition-transform', legalOpen && 'rotate-180']" /> {{ legalOpen ? 'Show less' : 'Read the full release' }}
                </Button>
                <div
                    v-bind="field('consent')"
                    :class="cn('rounded-xl border p-3.5 transition-colors', f.consent ? 'border-primary/40 bg-primary-soft/40' : errors.consent ? 'border-danger/60' : '')"
                >
                    <Checkbox v-model="f.consent">
                        <span class="font-medium">“{{ ctx.pigmentAck }}”</span>
                        <span class="block text-[13px] text-muted-foreground">I have read and agree to the release above.</span>
                    </Checkbox>
                    <p v-if="errors.consent" role="alert" class="mt-1 pl-6 text-[13px] font-medium text-danger">{{ errors.consent }}</p>
                </div>
            </CardBody>
        </Card>

        <Card class="animate-page">
            <CardHeader title="Medical history" />
            <ul class="divide-y">
                <li v-for="q in ctx.questions" :key="q.key" class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <span class="text-sm">{{ q.label }}</span>
                    <div role="radiogroup" :aria-label="q.label" class="inline-flex shrink-0 self-start rounded-lg bg-muted p-0.5 sm:self-auto">
                        <button
                            v-for="[v, label] in [['1', 'Yes'], ['0', 'No']]"
                            :key="v"
                            type="button"
                            role="radio"
                            :aria-checked="f.answers[q.key] === v"
                            :class="cn('h-8 min-w-14 rounded-md px-3 text-[13px] font-medium transition-all', f.answers[q.key] === v ? 'bg-card shadow-[var(--shadow-card)]' : 'text-muted-foreground hover:text-foreground')"
                            @click="f.answers[q.key] = v"
                        >
                            {{ label }}
                        </button>
                    </div>
                </li>
            </ul>
            <CardBody class="border-t">
                <p class="mb-3 text-sm font-medium">Any history of or current conditions of <span class="font-normal text-muted-foreground">(check all that apply)</span></p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="c in ctx.conditions"
                        :key="c.key"
                        :class="cn('flex cursor-pointer items-center gap-2.5 rounded-lg border px-3 py-2 text-sm transition-colors', f.conditions.includes(c.key) ? 'border-warning/50 bg-warning-soft/50' : 'hover:bg-muted/40')"
                    >
                        <input v-model="f.conditions" type="checkbox" :value="c.key" class="size-4 shrink-0 rounded border-input accent-[var(--primary)]" />
                        {{ c.label }}
                    </label>
                </div>
                <div class="mt-4" v-bind="field('note')">
                    <Field :label="ctx.disclosurePrompt" :required="flagged" :error="errors.note">
                        <template #default="p">
                            <Textarea v-bind="fieldProps(p)" v-model="f.note" rows="4" placeholder="Please provide details here…" />
                        </template>
                    </Field>
                </div>
                <p class="mt-2 flex items-start gap-2 rounded-lg bg-warning-soft/50 px-3 py-2 text-[12.5px] text-muted-foreground">
                    <AlertTriangle class="mt-0.5 size-3.5 shrink-0 text-warning" /> {{ ctx.disclosureWarning }}
                </p>
            </CardBody>
        </Card>

        <Card class="animate-page">
            <CardHeader title="Client information" />
            <CardBody class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2" v-bind="field('name')">
                    <Field label="Name" required :error="errors.name">
                        <template #default="p"><Input v-bind="fieldProps(p)" v-model="f.name" autocomplete="name" placeholder="Enter your name" /></template>
                    </Field>
                </div>
                <Field label="Today's date">
                    <template #default="p"><Input v-bind="fieldProps(p)" :model-value="fmtDate(ctx.today)" readonly class="bg-muted/40" /></template>
                </Field>
                <div v-bind="field('birthdate')">
                    <Field label="Birth date" required :error="errors.birthdate" hint="You must be at least 18 years old.">
                        <template #default="p"><DateInput v-bind="fieldProps(p)" v-model="f.birthdate" :max="maxBirth" autocomplete="bday" /></template>
                    </Field>
                </div>
                <div class="sm:col-span-2" v-bind="field('phone')">
                    <Field label="Phone (H/W/C)" required :error="errors.phone">
                        <template #default="p"><Input v-bind="fieldProps(p)" v-model="f.phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="Enter your phone number" /></template>
                    </Field>
                </div>
                <div class="sm:col-span-2" v-bind="field('address')">
                    <Field label="Address" required :error="errors.address">
                        <template #default="p">
                            <input
                                :id="p.id"
                                ref="addressEl"
                                v-model="f.address"
                                :aria-invalid="p.invalid || undefined"
                                :aria-describedby="p.describedby"
                                :class="[FIELD, 'h-10 sm:h-9']"
                                maxlength="255"
                                autocomplete="off"
                                placeholder="Start typing your address…"
                            />
                        </template>
                    </Field>
                </div>
                <div class="sm:col-span-2">
                    <Field label="Address line 2">
                        <template #default="p"><Input v-bind="fieldProps(p)" v-model="f.address2" placeholder="Apartment, suite, etc. (optional)" /></template>
                    </Field>
                </div>
                <Field label="Country"><template #default="p"><Input v-bind="fieldProps(p)" v-model="f.country" autocomplete="country-name" /></template></Field>
                <Field label="State"><template #default="p"><Input v-bind="fieldProps(p)" v-model="f.state" autocomplete="address-level1" /></template></Field>
                <Field label="City"><template #default="p"><Input v-bind="fieldProps(p)" v-model="f.city" autocomplete="address-level2" /></template></Field>
                <Field label="Zip code"><template #default="p"><Input v-bind="fieldProps(p)" v-model="f.zipcode" autocomplete="postal-code" /></template></Field>
            </CardBody>
        </Card>

        <Card class="animate-page">
            <CardHeader title="Driving licence" description="A clear photo of both sides. You can take it with your phone camera." />
            <CardBody class="grid gap-4 sm:grid-cols-2">
                <div v-bind="field('drivingLicenceFront')">
                    <p class="mb-1.5 text-[13px] font-medium">Front <span class="text-danger">*</span></p>
                    <FileDrop v-model="f.front" accept="image/*" :max-mb="15" label="Add the front" :invalid="Boolean(errors.drivingLicenceFront)" @error="(m) => (errors.drivingLicenceFront = m)" />
                    <p v-if="errors.drivingLicenceFront" role="alert" class="mt-1 text-[13px] font-medium text-danger">{{ errors.drivingLicenceFront }}</p>
                </div>
                <div v-bind="field('drivingLicenceBack')">
                    <p class="mb-1.5 text-[13px] font-medium">Back <span class="text-danger">*</span></p>
                    <FileDrop v-model="f.back" accept="image/*" :max-mb="15" label="Add the back" :invalid="Boolean(errors.drivingLicenceBack)" @error="(m) => (errors.drivingLicenceBack = m)" />
                    <p v-if="errors.drivingLicenceBack" role="alert" class="mt-1 text-[13px] font-medium text-danger">{{ errors.drivingLicenceBack }}</p>
                </div>
            </CardBody>
        </Card>

        <Card class="animate-page">
            <CardHeader title="Signature">
                <template #actions>
                    <div role="radiogroup" aria-label="Signature type" class="inline-flex rounded-lg bg-muted p-0.5">
                        <button
                            v-for="[v, label] in [['digital', 'Draw'], ['file', 'Upload']]"
                            :key="v"
                            type="button"
                            role="radio"
                            :aria-checked="f.sigMode === v"
                            :class="cn('h-7 rounded-md px-3 text-[13px] font-medium transition-all', f.sigMode === v ? 'bg-card shadow-[var(--shadow-card)]' : 'text-muted-foreground hover:text-foreground')"
                            @click="setSigMode(v)"
                        >
                            {{ label }}
                        </button>
                    </div>
                </template>
            </CardHeader>
            <CardBody>
                <div class="mb-4 rounded-xl border bg-muted/30 p-3.5 text-[13px] leading-relaxed text-muted-foreground">
                    <p class="font-medium text-foreground">{{ ctx.signatureDeclaration }}</p>
                </div>
                <div v-bind="field('signature')">
                    <SignaturePad v-if="f.sigMode === 'digital'" v-model="f.digital" :invalid="Boolean(errors.signature)" @update:model-value="clearErr('signature')" />
                    <FileDrop v-else v-model="f.sigFile" accept="image/*" :max-mb="10" label="Upload your signature" :invalid="Boolean(errors.signature)" @error="(m) => (errors.signature = m)" />
                    <p v-if="errors.signature" role="alert" class="mt-1 text-[13px] font-medium text-danger">{{ errors.signature }}</p>
                </div>
                <p class="mt-3 flex items-start gap-2 text-xs text-muted-foreground">
                    <FileSignature class="mt-0.5 size-3.5 shrink-0" /> By signing you confirm the information above is true and that you agree to the release.
                </p>
            </CardBody>
        </Card>

        <Alert v-if="errors.submit" tone="danger">{{ errors.submit }}</Alert>

        <div class="sticky bottom-0 -mx-4 border-t bg-background/90 px-4 pb-[max(env(safe-area-inset-bottom),0.75rem)] pt-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
            <Button type="submit" size="lg" class="w-full" :loading="busy" :loading-text="progress !== null && progress < 100 ? `Uploading ${progress}%` : 'Submitting'">Submit</Button>
            <p class="mt-2 flex items-center justify-center gap-1.5 text-xs text-muted-foreground"><Lock class="size-3" /> Your form goes only to {{ ctx.artist.name }}</p>
        </div>
        <p class="pb-2 text-center text-[11.5px] text-muted-foreground">{{ ctx.ipNotice }}</p>
    </form>
</template>
