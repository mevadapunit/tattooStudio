<script setup>
import { ref } from 'vue';
import { Building2, Globe, Link2, Mail, User } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { captchaError, isEmail, isHttpUrl, multipart, PHONE_INVALID, precheckCaptcha, validPhone } from '@/lib/public/forms';
import LegacyDarkPage from '@/components/public/LegacyDarkPage.vue';
import FieldHtml from '@/components/public/FieldHtml.vue';
import Honeypot from '@/components/public/Honeypot.vue';
import MathCaptcha from '@/components/auth/MathCaptcha.vue';
import CollectionNotice from '@/components/auth/CollectionNotice.vue';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import Textarea from '@/components/ui/Textarea.vue';

/**
 * /advertise-here (tattoome-next components/site/forms/advertise-form.tsx): requests land in Admin › Advertise as
 * Pending. As before, a successful request shows "Thank you for advertising!" and clears the form on the page.
 */
const EMPTY = { companyName: '', contactPerson: '', companyWebsite: '', email: '', phone: '', description: '', link: '', consent: false, website: '', captchaId: '', captchaAnswer: '' };
const IMAGE_OK = ['image/jpeg', 'image/png', 'image/gif'];
const form = useForm(EMPTY);
const image = ref(null);
const imageError = ref(null);
const banner = ref(null);
const done = ref(false);
const progress = ref(null);
const captchaKey = ref(0);

function checkImage(f) {
    if (!f) return 'The image field is required.';
    if (!IMAGE_OK.includes(f.type)) return 'The image must be a file of type: jpeg, png, jpg, gif.';
    if (f.size > 10 * 1024 * 1024) return 'The image may not be greater than 10MB.';
    return null;
}
function onImage(f) {
    image.value = f;
    imageError.value = f ? checkImage(f) : null;
}

function check(v) {
    const e = {};
    const max = (k, n) => v[k].trim().length > n && (e[k] = `This field may not be greater than ${n} characters.`);
    max('companyName', 80);
    if (!v.contactPerson.trim()) e.contactPerson = 'The contact person field is required.';
    if (v.companyWebsite.trim() && !isHttpUrl(v.companyWebsite)) e.companyWebsite = 'The website must be a valid URL.';
    if (!v.email.trim()) e.email = 'The email field is required.';
    else if (!isEmail(v.email)) e.email = 'Please enter a valid email address.';
    if (v.phone.replace(/\D/g, '').length > 1 && !validPhone(v.phone)) e.phone = PHONE_INVALID;
    if (!v.description.trim()) e.description = 'The description field is required.';
    if (!v.link.trim()) e.link = 'The link field is required.';
    else if (!isHttpUrl(v.link)) e.link = 'The link must be a valid URL.';
    if (!v.consent) e.consent = 'The consent field must be accepted.';
    const c = captchaError(v);
    if (c) e.captchaAnswer = c;
    Object.assign(form.errors, e);
    return !Object.keys(e).length;
}

const send = form.submit(async (v) => {
    banner.value = null;
    done.value = false;
    const okFields = check(v);
    imageError.value = checkImage(image.value);
    if (!okFields || imageError.value) return;
    if (!(await precheckCaptcha(form))) {
        captchaKey.value++;
        return;
    }
    if (!(await confirmAction({ title: 'Submit your advertisement?', description: 'Our team reviews every request and replies by email.', confirmLabel: 'Submit' }))) return;
    progress.value = 0;
    try {
        await api.upload('/public/advertise', multipart(v, { image: image.value }), (p) => (progress.value = p));
        form.reset(EMPTY);
        image.value = null;
        done.value = true;
        captchaKey.value++;
        toast.success('Thank you for advertising! We will get back to you soon.');
        document.getElementById('advertise-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (e) {
        captchaKey.value++;
        if (isApiError(e) && e.fields?.image) imageError.value = e.fields.image;
        if (!isApiError(e) || !Object.keys(e.fields ?? {}).length) banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
        throw e;
    } finally {
        progress.value = null;
    }
});
const description = 'Advertise your brand on TattooMe. Reach thousands of tattoo lovers and grow your business.';
</script>

<template>
    <LegacyDarkPage path="advertise-here" title="Advertise Here" :description="description" body-class="md:py-[80px]">
        <template #title>Advertise Your Brand Here<br />Get Noticed!</template>
        <template #intro><p>Reach thousands of tattoo lovers and grow your business.</p></template>
        <template #default="{ fields: f }">
        <div class="mx-auto max-w-[1116px]">
            <FieldHtml k="heading" as="h2" :html="f.heading" class="text-[clamp(28px,2.93vw,40px)] leading-[1.2] font-normal" />
            <FieldHtml k="intro" :html="f.intro" class="wp-hero-intro mt-5 mb-8 text-[#888]" />
            <div id="advertise-form" class="scroll-mt-24">
                <form method="post" novalidate class="space-y-5" @submit.prevent="send">
                    <Alert v-if="done" tone="success" title="Thank you for advertising!">We will get back to you soon.</Alert>
                    <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
                    <Honeypot v-model="form.values.website" />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <Field v-slot="{ id, invalid, describedby }" label="Company Name" :error="form.errors.companyName">
                            <Input :id="id" v-model="form.values.companyName" :invalid="invalid" :aria-describedby="describedby" autocomplete="organization" placeholder="Enter Company Name" maxlength="80">
                                <template #leading><Building2 /></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id, invalid, describedby }" label="Contact Person" required :error="form.errors.contactPerson">
                            <Input :id="id" v-model="form.values.contactPerson" :invalid="invalid" :aria-describedby="describedby" autocomplete="name" placeholder="Enter Contact Person" maxlength="80">
                                <template #leading><User /></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id, invalid, describedby }" label="Website" :error="form.errors.companyWebsite">
                            <Input :id="id" v-model="form.values.companyWebsite" :invalid="invalid" :aria-describedby="describedby" type="url" inputmode="url" autocomplete="url" placeholder="https://example.com" maxlength="500">
                                <template #leading><Globe /></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id, invalid, describedby }" label="Email" required :error="form.errors.email">
                            <Input :id="id" v-model="form.values.email" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="email" placeholder="Enter Email" maxlength="255">
                                <template #leading><Mail /></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id, invalid, describedby }" label="Phone Number" :error="form.errors.phone">
                            <PhoneInput :id="id" v-model="form.values.phone" :invalid="invalid" :aria-describedby="describedby" placeholder="(123) 456-7890" />
                        </Field>
                    </div>

                    <Field v-slot="{ id, invalid, describedby }" label="Short Description" required :error="form.errors.description">
                        <Textarea :id="id" v-model="form.values.description" :invalid="invalid" :aria-describedby="describedby" rows="4" placeholder="Enter Short Description" maxlength="2000" />
                    </Field>

                    <div class="space-y-1.5">
                        <p class="text-[13px] font-medium text-foreground/90">Upload Image<span class="ml-0.5 text-danger">*</span></p>
                        <FileDrop
                            :model-value="image"
                            accept="image/jpeg,image/png,image/gif"
                            :max-mb="10"
                            :progress="progress"
                            :invalid="!!imageError"
                            label="Drop a file here or click to upload"
                            hint="JPEG, PNG, JPG or GIF · up to 10 MB"
                            @update:model-value="onImage"
                            @error="imageError = 'The image may not be greater than 10MB.'"
                        />
                        <p v-if="imageError" role="alert" class="text-[13px] font-medium text-danger">{{ imageError }}</p>
                    </div>

                    <Field v-slot="{ id, invalid, describedby }" label="Link to Website or IG" required :error="form.errors.link">
                        <Input :id="id" v-model="form.values.link" :invalid="invalid" :aria-describedby="describedby" type="url" inputmode="url" placeholder="https://example.com or https://instagram.com/..." maxlength="500">
                            <template #leading><Link2 /></template>
                        </Input>
                    </Field>

                    <div class="space-y-1.5">
                        <label class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed">
                            <input v-model="form.values.consent" type="checkbox" :aria-invalid="!!form.errors.consent || undefined" class="mt-0.5 size-4 shrink-0 rounded accent-[var(--primary)]" />
                            <span>I consent to the submitted information being stored for record-keeping purposes.<span class="ml-0.5 text-danger">*</span></span>
                        </label>
                        <p v-if="form.errors.consent" class="text-[13px] font-medium text-danger">{{ form.errors.consent }}</p>
                    </div>

                    <MathCaptcha v-model:id="form.values.captchaId" v-model:answer="form.values.captchaAnswer" :refresh-key="captchaKey" :error="form.errors.captchaAnswer || form.errors.captchaId" />

                    <CollectionNotice>We use these details to review your advertising request and contact you about it.</CollectionNotice>

                    <Button type="submit" size="lg" class="w-full sm:w-auto" :loading="progress !== null" loading-text="Submitting...">Submit</Button>
                </form>
            </div>
        </div>
        </template>
    </LegacyDarkPage>
</template>
