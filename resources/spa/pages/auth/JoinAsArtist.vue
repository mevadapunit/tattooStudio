<script setup>
import { reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { AtSign, Camera, CheckCircle2, Mail, MapPin, User } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { LEGAL_LINKS, errorFields } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import AuthHeading from '@/components/auth/AuthHeading.vue';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import CollectionNotice from '@/components/auth/CollectionNotice.vue';
import LegalLink from '@/components/auth/LegalLink.vue';
import MathCaptcha from '@/components/auth/MathCaptcha.vue';

/** /join-as-artist: request an artist account (tattoome-next components/auth/artist-request-form.tsx). */
const done = ref(false);
const banner = ref(null);
const captchaKey = ref(0);
const submitting = ref(false);
const f = reactive({ firstName: '', lastName: '', username: '', email: '', phone: '', instagram: '', shopAddress: '', referredBy: '', referredEmail: '', website: '', acceptTerms: false, captchaId: '', captchaAnswer: '' });
const e = reactive({});
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
function check(k) {
    const v = f[k];
    switch (k) {
        case 'firstName': return v.trim() ? null : 'First name is required';
        case 'lastName': return v.trim() ? null : 'Last name is required';
        case 'username': return v.trim().length < 3 ? 'At least 3 characters' : !/^[a-zA-Z0-9_.]+$/.test(v.trim()) ? 'Letters, numbers, dots and underscores only' : null;
        case 'email': return EMAIL.test(v.trim()) ? null : 'Enter a valid email address';
        case 'phone': return v.replace(/\D/g, '').length >= 10 ? null : 'Enter a valid phone number';
        case 'instagram': return v.trim() ? null : 'Enter your Instagram';
        case 'referredEmail': return !v.trim() || EMAIL.test(v.trim()) ? null : 'Enter a valid email address';
        case 'acceptTerms': return v ? null : 'Please accept the terms to continue';
        case 'captchaAnswer': return !f.captchaId ? 'Please wait for the security question to load' : /^\d{1,2}$/.test(v) ? null : 'Please answer the security question';
        default: return null;
    }
}
const blur = (k) => (e[k] = check(k));
const FIELDS = ['firstName', 'lastName', 'username', 'email', 'phone', 'instagram', 'referredEmail', 'acceptTerms', 'captchaAnswer'];

async function submit() {
    let ok = true;
    for (const k of FIELDS) if ((e[k] = check(k))) ok = false;
    if (!ok) return;
    banner.value = null;
    submitting.value = true;
    try {
        await api.post('/auth/artist-request', { ...f });
        done.value = true;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
        for (const [k, v] of Object.entries(errorFields(err))) e[k === 'captchaId' ? 'captchaAnswer' : k] = v;
        banner.value = isApiError(err) ? err.message : 'Something went wrong. Please try again.';
        captchaKey.value++;
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div v-if="done" class="animate-rise text-center">
        <div class="mx-auto mb-6 grid size-16 place-items-center rounded-full bg-success-soft text-success"><CheckCircle2 class="size-8" /></div>
        <h1 class="text-2xl font-semibold tracking-tight">Request received</h1>
        <p class="mt-3 text-muted-foreground">Thanks for applying! Our team reviews every artist personally. We'll email you within 1–2 business days with next steps.</p>
        <Button to="/sign-in" variant="outline" class="mt-8">Back to sign in</Button>
    </div>

    <template v-else>
        <AuthHeading title="Join as an artist" subtitle="Showcase your portfolio, get quote requests and run bookings, payments and your studio in one place." />
        <form method="post" novalidate class="space-y-5" @submit.prevent="submit">
            <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
            <!-- Honeypot: hidden from people -->
            <input v-model="f.website" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="absolute -left-[9999px] size-px opacity-0" />

            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="First name" required :error="e.firstName">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="f.firstName" :invalid="invalid" :aria-describedby="describedby" autocomplete="given-name" maxlength="50" autofocus @blur="blur('firstName')">
                            <template #leading><User /></template>
                        </Input>
                    </template>
                </Field>
                <Field label="Last name" required :error="e.lastName">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="f.lastName" :invalid="invalid" :aria-describedby="describedby" autocomplete="family-name" maxlength="50" @blur="blur('lastName')" />
                    </template>
                </Field>
            </div>
            <Field label="Username" required :error="e.username" hint="This becomes your public profile link.">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="f.username" :invalid="invalid" :aria-describedby="describedby" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="50" @blur="blur('username')">
                        <template #leading><AtSign /></template>
                    </Input>
                </template>
            </Field>
            <Field label="Email" required :error="e.email">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="f.email" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="email" @blur="blur('email')">
                        <template #leading><Mail /></template>
                    </Input>
                </template>
            </Field>
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Phone" required :error="e.phone">
                <template #default="{ id, invalid, describedby }">
                    <PhoneInput :id="id" v-model="f.phone" :invalid="invalid" :aria-describedby="describedby" @blur="blur('phone')" />
                </template>
            </Field>
                <Field label="Instagram" required :error="e.instagram">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="f.instagram" :invalid="invalid" :aria-describedby="describedby" autocapitalize="none" spellcheck="false" placeholder="@yourstudio" maxlength="255" @blur="blur('instagram')">
                            <template #leading><Camera /></template>
                        </Input>
                    </template>
                </Field>
            </div>
            <Field label="Shop address" :error="e.shopAddress">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="f.shopAddress" :invalid="invalid" :aria-describedby="describedby" autocomplete="street-address" placeholder="Start typing an address" maxlength="500">
                        <template #leading><MapPin /></template>
                    </Input>
                </template>
            </Field>

            <details class="group rounded-xl border bg-muted/30 px-4 py-3 [&_summary::-webkit-details-marker]:hidden">
                <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-semibold">
                    Were you referred by another artist?
                    <span class="text-primary transition-transform group-open:rotate-45">+</span>
                </summary>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <Field label="Referrer name">
                        <template #default="{ id }"><Input :id="id" v-model="f.referredBy" autocomplete="off" maxlength="100" /></template>
                    </Field>
                    <Field label="Referrer email" :error="e.referredEmail">
                        <template #default="{ id, invalid, describedby }">
                            <Input :id="id" v-model="f.referredEmail" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="off" @blur="blur('referredEmail')" />
                        </template>
                    </Field>
                </div>
            </details>

            <label class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed">
                <input v-model="f.acceptTerms" type="checkbox" :aria-invalid="Boolean(e.acceptTerms) || undefined" class="mt-0.5 size-4 shrink-0 rounded accent-[var(--primary)]" @change="blur('acceptTerms')" />
                <span>
                    I agree to the <LegalLink :href="LEGAL_LINKS.terms">Terms</LegalLink>, <LegalLink :href="LEGAL_LINKS.artistTerms">Artist Terms</LegalLink> and
                    <LegalLink :href="LEGAL_LINKS.privacy">Privacy Policy</LegalLink>.
                </span>
            </label>
            <p v-if="e.acceptTerms" class="-mt-3 text-[13px] font-medium text-danger">{{ e.acceptTerms }}</p>

            <MathCaptcha v-model:id="f.captchaId" v-model:answer="f.captchaAnswer" :error="e.captchaAnswer" :refresh-key="captchaKey" />

            <CollectionNotice>We use these details to review your request and set up your artist account.</CollectionNotice>

            <Button type="submit" size="lg" class="w-full" :loading="submitting" loading-text="Sending request">Request artist account</Button>
        </form>
        <p class="mt-8 text-center text-sm text-muted-foreground">
            Already approved?
            <RouterLink to="/login" class="font-semibold text-primary hover:underline">Sign in</RouterLink>
        </p>
    </template>
</template>
