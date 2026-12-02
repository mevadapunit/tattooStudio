<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { CalendarRange, Mail, MapPin, User } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { useForm } from '@/composables/useForm';
import { attachAddressAutocomplete, loadGooglePlaces } from '@/lib/public/scripts';
import { captchaError, isEmail, multipart, PHONE_INVALID, precheckCaptcha, US_STATE_NAMES, validPhone } from '@/lib/public/forms';
import LegacyDarkPage from '@/components/public/LegacyDarkPage.vue';
import FieldHtml from '@/components/public/FieldHtml.vue';
import Honeypot from '@/components/public/Honeypot.vue';
import PrefixInput from '@/components/public/PrefixInput.vue';
import MathCaptcha from '@/components/auth/MathCaptcha.vue';
import CollectionNotice from '@/components/auth/CollectionNotice.vue';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import DatePicker from '@/components/ui/DatePicker.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Textarea from '@/components/ui/Textarea.vue';

/**
 * /convention-form (tattoome-next components/site/forms/convention-form.tsx, legacy layout): "Submit New Event".
 * Submissions land in Admin › Conventions as Pending; then /convention-thankyou. Street address uses Google
 * Places (US) to fill city, state and ZIP, as before.
 */
const router = useRouter();
const form = useForm({
    contactPerson: '', contactEmail: '', phoneNumber: '', eventName: '', eventId: '', eventLocationName: '', streetAddress: '', city: '', state: '', zip: '',
    eventStartDate: '', eventEndDate: '', eventDescription: '', facebook: '', instagram: '', eventWebsite: '', tickets: '', email: '', boothInformation: '',
    numberOfArtists: '', numberOfVendors: '', consent: false, latitude: '', longitude: '', website: '', captchaId: '', captchaAnswer: '',
});
const banner = ref(null);
const bannerError = ref(null);
const alert = ref(null);
const progress = ref(null);
const captchaKey = ref(0);
const addressBox = ref(null);
const STATES = US_STATE_NAMES.map((n) => ({ value: n, label: n }));
const BANNER_OK = ['image/jpeg', 'image/png'];
let detach = null;

onMounted(async () => {
    try {
        const { mapsKey } = await api.get('/public/convention/config');
        if (!mapsKey) return;
        const google = await loadGooglePlaces(mapsKey);
        const input = addressBox.value?.querySelector('input');
        if (!input) return;
        detach = attachAddressAutocomplete(google, input, (p) => {
            const v = form.values;
            if (p.street) v.streetAddress = p.street;
            if (p.city) v.city = p.city;
            if (p.state) v.state = US_STATE_NAMES.find((n) => n.toLowerCase() === String(p.state).toLowerCase()) ?? p.state;
            if (p.zip) v.zip = p.zip;
            v.latitude = String(p.lat);
            v.longitude = String(p.lng);
            ['streetAddress', 'city', 'state', 'zip'].forEach((k) => delete form.errors[k]);
        });
    } catch {
        // Typing the address by hand still works.
    }
});
onBeforeUnmount(() => detach?.());

// A new start date after the end date clears the end date.
watch(() => form.values.eventStartDate, (start) => {
    if (start && form.values.eventEndDate && form.values.eventEndDate < start) form.values.eventEndDate = '';
});

function checkBanner(f) {
    if (!f) return 'The event banner field is required.';
    if (!BANNER_OK.includes(f.type)) return 'The event banner must be a file of type: jpeg, png, jpg.';
    if (f.size > 2 * 1024 * 1024) return 'The event banner may not be greater than 2MB.';
    return null;
}
function onBanner(f) {
    banner.value = f;
    bannerError.value = f ? checkBanner(f) : null;
}

function check(v) {
    const e = {};
    const req = { contactPerson: 'The contact person field is required.', eventName: 'The event name field is required.', streetAddress: 'The street address field is required.', city: 'The city field is required.', state: 'The state field is required.', zip: 'The zip code field is required.', eventDescription: 'The event description field is required.' };
    for (const [k, msg] of Object.entries(req)) if (!String(v[k]).trim()) e[k] = msg;
    if (!v.contactEmail.trim()) e.contactEmail = 'The contact email field is required.';
    else if (!isEmail(v.contactEmail)) e.contactEmail = 'Please enter a valid email address.';
    if (v.email.trim() && !isEmail(v.email)) e.email = 'Please enter a valid email address.';
    if (v.phoneNumber.replace(/\D/g, '').length > 1 && !validPhone(v.phoneNumber)) e.phoneNumber = PHONE_INVALID;
    if (!v.eventStartDate) e.eventStartDate = 'The event start date field is required.';
    if (!v.eventEndDate) e.eventEndDate = 'The event end date field is required.';
    else if (v.eventStartDate && v.eventEndDate < v.eventStartDate) e.eventEndDate = 'The event end date must be on or after the event start date.';
    for (const k of ['numberOfArtists', 'numberOfVendors']) {
        const n = v[k];
        if (n === '' || n === null) continue;
        if (!/^\d+$/.test(String(n))) e[k] = 'Enter a whole number.';
        else if (Number(n) > 100000) e[k] = 'This field may not be greater than 100000.';
    }
    if (!v.consent) e.consent = 'You must consent to the terms.';
    const c = captchaError(v);
    if (c) e.captchaAnswer = c;
    Object.assign(form.errors, e);
    return !Object.keys(e).length;
}

const send = form.submit(async (v) => {
    alert.value = null;
    const okFields = check(v);
    bannerError.value = checkBanner(banner.value);
    if (bannerError.value) {
        document.getElementById('event-banner')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }
    if (!okFields) return;
    if (!(await precheckCaptcha(form))) {
        captchaKey.value++;
        return;
    }
    const ok = await confirmAction({ title: 'Submit this event?', description: `“${v.eventName}” goes to our team for review. We'll email ${v.contactEmail} once it's live.`, confirmLabel: 'Submit event' });
    if (!ok) return;
    progress.value = 0;
    try {
        await api.upload('/public/convention', multipart(v, { banner: banner.value }), (p) => (progress.value = p));
        router.push('/convention-thankyou');
    } catch (e) {
        if (isApiError(e) && e.fields?.banner) bannerError.value = e.fields.banner;
        if (!isApiError(e) || !Object.keys(e.fields ?? {}).length) alert.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
        captchaKey.value++;
        progress.value = null;
        throw e;
    }
});
const descLength = computed(() => form.values.eventDescription.length);
const description = 'Promote your tattoo event on TattooMe for free. Events are searchable by year, month and state.';
const TEXT = [
    ['eventName', 'Event Name', 'Enter Event Name', true, CalendarRange, 120],
    ['eventId', 'Event ID#', 'Enter Event ID', false, null, 50],
    ['eventLocationName', 'Event Location Name', 'Enter Event Location Name', false, null, 120],
];
const LINKS = [
    ['facebook', 'Facebook', 'facebook.com/', 'Enter username (e.g., xyz)', true],
    ['instagram', 'Instagram', 'instagram.com/', 'Enter username (e.g., xyz)', true],
    ['eventWebsite', 'Website', 'https://', 'Enter website (e.g., mywebsite.com)', false],
    ['tickets', 'Tickets', 'https://', 'Enter ticket URL (e.g., tickets.com/event)', false],
];
</script>

<template>
    <LegacyDarkPage path="convention-form" title="Submit Convention" :description="description" body-class="md:py-[80px]">
        <template #title>Promote Your Tattoo Event Here<br />For FREE!</template>
        <template #intro>
            <p>Our events are searchable by Year + Month + State.</p>
            <p>If you need to make any changes after you submit an event,</p>
            <p>Email us : <a href="mailto:info@tattoome.net" class="text-[#28a745] underline underline-offset-2 hover:text-[#5dd879]">info@tattoome.net</a></p>
        </template>
        <template #default="{ fields: f }">
            <div class="mx-auto max-w-[1056px]">
                <FieldHtml k="heading" as="h2" :html="f.heading" class="text-[clamp(28px,2.93vw,40px)] leading-[1.2] font-normal" />
                <FieldHtml k="intro" :html="f.intro" class="wp-hero-intro mt-5 mb-8 text-[#888]" />

                <form method="post" novalidate class="space-y-8" @submit.prevent="send">
                    <Alert v-if="alert" tone="danger">{{ alert }}</Alert>
                    <Honeypot v-model="form.values.website" />

                    <section class="space-y-5" aria-labelledby="cf-event">
                        <h3 id="cf-event" class="text-sm font-semibold uppercase tracking-wide text-muted-foreground">Event</h3>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <Field v-slot="{ id, invalid, describedby }" label="Contact Person" required :error="form.errors.contactPerson">
                                <Input :id="id" v-model="form.values.contactPerson" :invalid="invalid" :aria-describedby="describedby" autocomplete="name" placeholder="Enter Contact Person" maxlength="80">
                                    <template #leading><User /></template>
                                </Input>
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Contact Email" required :error="form.errors.contactEmail">
                                <Input :id="id" v-model="form.values.contactEmail" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="email" placeholder="Enter Contact Email" maxlength="100">
                                    <template #leading><Mail /></template>
                                </Input>
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Phone Number" :error="form.errors.phoneNumber">
                                <PhoneInput :id="id" v-model="form.values.phoneNumber" :invalid="invalid" :aria-describedby="describedby" placeholder="Enter Phone Number" />
                            </Field>
                            <Field v-for="[k, label, ph, req, icon, max] in TEXT" :key="k" v-slot="{ id, invalid, describedby }" :label="label" :required="req" :error="form.errors[k]">
                                <Input :id="id" v-model="form.values[k]" :invalid="invalid" :aria-describedby="describedby" autocomplete="off" :placeholder="ph" :maxlength="max">
                                    <template v-if="icon" #leading><component :is="icon" /></template>
                                </Input>
                            </Field>
                        </div>
                        <div ref="addressBox">
                            <Field v-slot="{ id, invalid, describedby }" label="Street Address" required :error="form.errors.streetAddress">
                                <Input :id="id" v-model="form.values.streetAddress" :invalid="invalid" :aria-describedby="describedby" autocomplete="street-address" placeholder="Enter Street Address" maxlength="160">
                                    <template #leading><MapPin /></template>
                                </Input>
                            </Field>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-3">
                            <Field v-slot="{ id, invalid, describedby }" label="City" required :error="form.errors.city">
                                <Input :id="id" v-model="form.values.city" :invalid="invalid" :aria-describedby="describedby" autocomplete="address-level2" placeholder="Enter City" maxlength="80" />
                            </Field>
                            <Field v-slot="{ id, invalid }" label="State" required :error="form.errors.state">
                                <Select :id="id" v-model="form.values.state" :options="STATES" :invalid="invalid" placeholder="Select State" />
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Zip Code" required :error="form.errors.zip">
                                <Input :id="id" v-model="form.values.zip" :invalid="invalid" :aria-describedby="describedby" autocomplete="postal-code" placeholder="Enter Zip Code" maxlength="10" />
                            </Field>
                        </div>

                        <div id="event-banner" class="scroll-mt-28 space-y-1.5">
                            <p class="text-[13px] font-medium text-foreground/90">
                                Upload Event Banner <span class="font-normal text-muted-foreground">(Max: 2MB, JPEG/PNG/JPG)</span><span class="ml-0.5 text-danger">*</span>
                            </p>
                            <FileDrop
                                :model-value="banner"
                                accept="image/jpeg,image/png"
                                :max-mb="2"
                                :progress="progress"
                                :invalid="!!bannerError"
                                label="Drop a file here or click to upload"
                                hint="JPEG, PNG or JPG · up to 2 MB"
                                @update:model-value="onBanner"
                                @error="bannerError = 'The event banner may not be greater than 2MB.'"
                            />
                            <p v-if="bannerError" role="alert" class="text-[13px] font-medium text-danger">{{ bannerError }}</p>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <Field v-slot="{ id, invalid }" label="Event Start Date" required :error="form.errors.eventStartDate">
                                <DatePicker :id="id" v-model="form.values.eventStartDate" :invalid="invalid" placeholder="Select Start Date" />
                            </Field>
                            <Field v-slot="{ id, invalid }" label="Event End Date" required :error="form.errors.eventEndDate">
                                <DatePicker :id="id" v-model="form.values.eventEndDate" :invalid="invalid" :min="form.values.eventStartDate || null" placeholder="Select End Date" />
                            </Field>
                        </div>

                        <Field v-slot="{ id, invalid, describedby }" label="Event Description (2000 characters max)" required :error="form.errors.eventDescription" :hint="`${descLength}/2000`">
                            <Textarea :id="id" v-model="form.values.eventDescription" :invalid="invalid" :aria-describedby="describedby" rows="5" maxlength="2000" placeholder="Enter Event Description" />
                        </Field>
                    </section>

                    <section class="space-y-5" aria-labelledby="cf-links">
                        <h3 id="cf-links" class="text-sm font-semibold uppercase tracking-wide text-muted-foreground">Links &amp; details</h3>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <Field v-for="[k, label, lead, ph, www] in LINKS" :key="k" v-slot="{ id, invalid, describedby }" :label="label" :error="form.errors[k]">
                                <PrefixInput :id="id" v-model="form.values[k]" :invalid="invalid" :aria-describedby="describedby" :placeholder="ph" maxlength="255">
                                    <span v-if="www" class="hidden sm:inline">https://www.</span>{{ lead }}
                                </PrefixInput>
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Email" :error="form.errors.email">
                                <Input :id="id" v-model="form.values.email" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="off" placeholder="Enter Email" maxlength="100">
                                    <template #leading><Mail /></template>
                                </Input>
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Booth Information" :error="form.errors.boothInformation">
                                <Textarea :id="id" v-model="form.values.boothInformation" :invalid="invalid" :aria-describedby="describedby" rows="3" class="min-h-10" placeholder="Enter Booth Information" maxlength="5000" />
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Number Of Tattoo Artists" :error="form.errors.numberOfArtists">
                                <Input :id="id" v-model="form.values.numberOfArtists" :invalid="invalid" :aria-describedby="describedby" type="number" min="1" max="100000" step="1" inputmode="numeric" placeholder="Enter Number Of Tattoo Artists" />
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Number Of Vendors" :error="form.errors.numberOfVendors">
                                <Input :id="id" v-model="form.values.numberOfVendors" :invalid="invalid" :aria-describedby="describedby" type="number" min="1" max="100000" step="1" inputmode="numeric" placeholder="Enter Number Of Vendors" />
                            </Field>
                        </div>
                    </section>

                    <div class="space-y-1.5">
                        <label class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed">
                            <input v-model="form.values.consent" type="checkbox" :aria-invalid="!!form.errors.consent || undefined" class="mt-0.5 size-4 shrink-0 rounded accent-[var(--primary)]" />
                            <span>I consent to the submitted information being stored for record-keeping purposes.<span class="ml-0.5 text-danger">*</span></span>
                        </label>
                        <p v-if="form.errors.consent" class="text-[13px] font-medium text-danger">{{ form.errors.consent }}</p>
                    </div>

                    <MathCaptcha v-model:id="form.values.captchaId" v-model:answer="form.values.captchaAnswer" :refresh-key="captchaKey" :error="form.errors.captchaAnswer || form.errors.captchaId" />

                    <CollectionNotice>We use these details to review your convention listing and contact you about it.</CollectionNotice>

                    <Button type="submit" size="lg" class="w-full sm:w-auto" :loading="progress !== null" loading-text="Submitting...">Submit</Button>
                </form>
            </div>
        </template>
    </LegacyDarkPage>
</template>
