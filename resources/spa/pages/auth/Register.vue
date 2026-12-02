<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ArrowLeft, ArrowRight, AtSign, Check, Loader2, Mail, User, X } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { LEGAL_LINKS, errorFields, passEmail } from '@/lib/auth/index';
import { US_STATES } from '@/lib/customer/constants';
import { cn } from '@/lib/utils';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import DateInput from '@/components/ui/DateInput.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import AuthHeading from '@/components/auth/AuthHeading.vue';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import CollectionNotice from '@/components/auth/CollectionNotice.vue';
import LegalLink from '@/components/auth/LegalLink.vue';
import MathCaptcha from '@/components/auth/MathCaptcha.vue';
import PasswordStrength from '@/components/auth/PasswordStrength.vue';

/** Customer sign-up in two steps, then /verify-email (tattoome-next components/auth/register-form.tsx). */
const router = useRouter();
const STEPS = [
    { title: 'Account', fields: ['firstName', 'lastName', 'username', 'email', 'password', 'confirmPassword'] },
    { title: 'About you', fields: ['phone', 'state', 'zipcode', 'dob', 'sex', 'leadSourceId', 'otherLeadSource', 'acceptTerms', 'captchaAnswer'] },
];
const step = ref(0);
const banner = ref(null);
const captchaKey = ref(0);
const submitting = ref(false);
const leadSources = ref(null);
const f = reactive({
    firstName: '', lastName: '', username: '', email: '', password: '', confirmPassword: '',
    phone: '', state: '', zipcode: '', dob: '', sex: '', leadSourceId: '', otherLeadSource: '', acceptTerms: false, captchaId: '', captchaAnswer: '',
});
const e = reactive({});
const STATES = US_STATES.map((s) => ({ value: s, label: s }));
const isOther = computed(() => leadSources.value?.find((l) => String(l.id) === String(f.leadSourceId))?.name.toLowerCase() === 'other');

onMounted(async () => {
    leadSources.value = (await api.get('/auth/lookups').catch(() => ({ leadSources: [] }))).leadSources;
});

// Username availability (debounced).
const avail = reactive({ checking: false, available: undefined });
let t = null;
watch(
    () => f.username,
    (u) => {
        clearTimeout(t);
        avail.available = undefined;
        const valid = /^[a-zA-Z0-9_.]{3,50}$/.test(u.trim());
        avail.checking = valid;
        if (!valid) return;
        t = setTimeout(async () => {
            try {
                const r = await api.get('/auth/username-available', { username: u.trim() });
                if (u === f.username) avail.available = r.available;
            } catch {
                /* ignore */
            } finally {
                if (u === f.username) avail.checking = false;
            }
        }, 450);
    },
);

const now = new Date();
const maxDob = new Date(now.getFullYear() - 18, now.getMonth(), now.getDate()).toISOString().slice(0, 10);
function check(name) {
    const v = f[name];
    const p = f.password;
    switch (name) {
        case 'firstName': return v.trim() ? null : 'First name is required';
        case 'lastName': return v.trim() ? null : 'Last name is required';
        case 'username': return v.trim().length < 3 ? 'At least 3 characters' : !/^[a-zA-Z0-9_.]+$/.test(v.trim()) ? 'Letters, numbers, dots and underscores only' : null;
        case 'email': return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? null : 'Enter a valid email address';
        case 'password': return p.length < 8 ? 'At least 8 characters' : p.length > 72 ? 'At most 72 characters' : !/[a-z]/.test(p) ? 'Add a lowercase letter' : !/[A-Z]/.test(p) ? 'Add an uppercase letter' : !/\d/.test(p) ? 'Add a number' : null;
        case 'confirmPassword': return !v ? 'Please re-enter your password' : v !== p ? 'Passwords do not match' : null;
        case 'phone': return v.replace(/\D/g, '').length === 10 ? null : 'Enter a valid mobile number';
        case 'state': return v ? null : 'Select your state';
        case 'zipcode': return /^\d{5}$/.test(v) ? null : 'Enter a 5-digit ZIP code';
        case 'dob': return v && v <= maxDob ? null : 'You must be at least 18 years old';
        case 'sex': return v ? null : 'Select an option';
        case 'leadSourceId': return v ? null : 'Tell us how you heard about us';
        case 'otherLeadSource': return isOther.value && !v.trim() ? 'Tell us where you heard about us' : null;
        case 'acceptTerms': return v ? null : 'Please accept the terms to continue';
        case 'captchaAnswer': return !f.captchaId ? 'Please wait for the security question to load' : /^\d{1,2}$/.test(v) ? null : 'Please answer the security question';
        default: return null;
    }
}
function validate(fields) {
    let ok = true;
    for (const k of fields) {
        e[k] = check(k);
        if (e[k]) ok = false;
    }
    return ok;
}
const blur = (k) => (e[k] = check(k));

function next() {
    if (!validate(STEPS[0].fields)) return;
    if (avail.available === false) {
        e.username = 'This username is taken';
        return;
    }
    step.value = 1;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function submit() {
    if (!validate(STEPS[0].fields)) return (step.value = 0);
    if (!validate(STEPS[1].fields)) return;
    banner.value = null;
    submitting.value = true;
    try {
        const r = await api.post('/auth/register', { ...f, email: f.email.trim().toLowerCase(), username: f.username.trim(), leadSourceId: Number(f.leadSourceId) });
        passEmail(r.email);
        router.push({ path: '/verify-email', query: { wait: r.resendIn } });
    } catch (err) {
        const fields = errorFields(err);
        for (const [k, v] of Object.entries(fields)) e[k === 'captchaId' ? 'captchaAnswer' : k] = v;
        captchaKey.value++;
        if (Object.keys(fields).some((k) => STEPS[0].fields.includes(k))) step.value = 0;
        banner.value = isApiError(err) ? err.message : 'Something went wrong. Please try again.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AuthHeading title="Create your account" subtitle="Save artists you love, request quotes and manage bookings in one place." />

    <ol class="mb-7 flex items-center gap-3" aria-label="Progress">
        <li v-for="(s, i) in STEPS" :key="s.title" class="flex flex-1 items-center gap-2.5">
            <span
                :class="
                    cn(
                        'grid size-7 shrink-0 place-items-center rounded-full border text-xs font-bold transition-all duration-300',
                        i < step && 'border-success bg-success text-white',
                        i === step && 'border-primary bg-primary text-primary-foreground shadow-md shadow-primary/30',
                        i > step && 'text-muted-foreground',
                    )
                "
                :aria-current="i === step ? 'step' : undefined"
            >
                <Check v-if="i < step" class="size-3.5" />
                <template v-else>{{ i + 1 }}</template>
            </span>
            <span :class="cn('text-sm font-semibold', i === step ? 'text-foreground' : 'text-muted-foreground')">{{ s.title }}</span>
            <span v-if="i < STEPS.length - 1" class="relative h-0.5 flex-1 overflow-hidden rounded-full bg-muted">
                <span class="absolute inset-y-0 left-0 bg-success transition-[width] duration-500" :style="{ width: step > i ? '100%' : '0%' }" />
            </span>
        </li>
    </ol>

    <form method="post" novalidate class="space-y-5" @submit.prevent="submit">
        <Alert v-if="banner" tone="danger">{{ banner }}</Alert>

        <div v-if="step === 0" key="s0" class="animate-rise space-y-5">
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

            <Field label="Username" required :error="e.username ?? (avail.available === false ? 'This username is taken' : null)" :hint="avail.available ? null : 'Letters, numbers, dots and underscores'">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="f.username" :invalid="invalid" :aria-describedby="describedby" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="50" @blur="blur('username')">
                        <template #leading><AtSign /></template>
                        <template #trailing>
                            <span class="grid size-8 place-items-center">
                                <Loader2 v-if="avail.checking" class="size-4 animate-spin text-muted-foreground" />
                                <Check v-else-if="avail.available === true" class="size-4 animate-fade-in text-success" />
                                <X v-else-if="avail.available === false" class="size-4 animate-fade-in text-danger" />
                            </span>
                        </template>
                    </Input>
                    <p v-if="avail.available && !e.username" class="text-[13px] font-medium text-success">Nice — that username is available</p>
                </template>
            </Field>

            <Field label="Email" required :error="e.email">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="f.email" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="email" placeholder="you@example.com" @blur="blur('email')">
                        <template #leading><Mail /></template>
                    </Input>
                </template>
            </Field>

            <Field label="Password" required :error="e.password">
                <template #default="{ id, invalid, describedby }">
                    <PasswordInput :id="id" v-model="f.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" @blur="blur('password')" />
                    <PasswordStrength :value="f.password" />
                </template>
            </Field>
            <Field label="Confirm password" required :error="e.confirmPassword">
                <template #default="{ id, invalid, describedby }">
                    <PasswordInput :id="id" v-model="f.confirmPassword" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" @blur="blur('confirmPassword')" />
                </template>
            </Field>

            <Button type="button" size="lg" class="w-full" @click="next">Continue <ArrowRight /></Button>
        </div>

        <div v-else key="s1" class="animate-rise space-y-5">
            <Field label="Mobile number" required :error="e.phone">
                <template #default="{ id, invalid, describedby }">
                    <PhoneInput :id="id" v-model="f.phone" :invalid="invalid" :aria-describedby="describedby" autofocus @blur="blur('phone')" />
                </template>
            </Field>

            <div class="grid grid-cols-[1fr_8rem] gap-4">
                <Field label="State" required :error="e.state">
                    <template #default="{ id, invalid, describedby }">
                        <NativeSelect :id="id" v-model="f.state" :invalid="invalid" :aria-describedby="describedby" :options="STATES" placeholder="Select state" @change="blur('state')" />
                    </template>
                </Field>
                <Field label="ZIP" required :error="e.zipcode">
                    <template #default="{ id, invalid, describedby }">
                        <Input
                            :id="id"
                            :model-value="f.zipcode"
                            :invalid="invalid"
                            :aria-describedby="describedby"
                            inputmode="numeric"
                            autocomplete="postal-code"
                            placeholder="90210"
                            maxlength="5"
                            @update:model-value="(v) => (f.zipcode = v.replace(/\D/g, '').slice(0, 5))"
                            @blur="blur('zipcode')"
                        />
                    </template>
                </Field>
            </div>

            <Field label="Date of birth" required :error="e.dob" hint="You must be 18 or older.">
                <template #default="{ id, invalid, describedby }">
                    <DateInput :id="id" v-model="f.dob" :invalid="invalid" :aria-describedby="describedby" :max="maxDob" min="1900-01-01" @blur="blur('dob')" />
                </template>
            </Field>

            <fieldset class="space-y-1.5">
                <legend class="text-sm font-semibold text-foreground/90">Gender<span class="ml-0.5 text-danger">*</span></legend>
                <div class="grid grid-cols-3 gap-2 pt-1.5">
                    <label
                        v-for="v in ['MALE', 'FEMALE', 'OTHER']"
                        :key="v"
                        class="flex h-11 cursor-pointer items-center justify-center rounded-lg border border-input bg-card text-sm font-semibold capitalize transition-all hover:border-foreground/30 has-[:checked]:border-primary has-[:checked]:bg-primary-soft has-[:checked]:text-primary has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-primary/15"
                    >
                        <input v-model="f.sex" type="radio" :value="v" class="sr-only" @change="blur('sex')" />
                        {{ v.toLowerCase() }}
                    </label>
                </div>
                <p v-if="e.sex" class="text-[13px] font-medium text-danger">{{ e.sex }}</p>
            </fieldset>

            <Field label="How did you hear about us?" required :error="e.leadSourceId">
                <template #default="{ id, invalid, describedby }">
                    <Skeleton v-if="!leadSources" class="h-11" />
                    <NativeSelect
                        v-else
                        :id="id"
                        v-model="f.leadSourceId"
                        :invalid="invalid"
                        :aria-describedby="describedby"
                        :options="leadSources.map((l) => ({ value: String(l.id), label: l.name }))"
                        placeholder="Choose one"
                        @change="blur('leadSourceId')"
                    />
                </template>
            </Field>

            <Field v-if="isOther" label="Please specify" required :error="e.otherLeadSource" class="animate-rise">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="f.otherLeadSource" :invalid="invalid" :aria-describedby="describedby" maxlength="255" autofocus />
                </template>
            </Field>

            <label class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed">
                <input v-model="f.acceptTerms" type="checkbox" class="mt-0.5 size-4 shrink-0 rounded accent-[var(--primary)]" @change="blur('acceptTerms')" />
                <span>
                    I agree to the <LegalLink :href="LEGAL_LINKS.terms">Terms of Service</LegalLink> and <LegalLink :href="LEGAL_LINKS.privacy">Privacy Policy</LegalLink> (and the
                    <LegalLink :href="LEGAL_LINKS.deposit">Deposit Policy</LegalLink>).
                </span>
            </label>
            <p v-if="e.acceptTerms" class="-mt-3 text-[13px] font-medium text-danger">{{ e.acceptTerms }}</p>
            <CollectionNotice class="-mt-2">We use your details to create your account, manage your bookings and contact you about them.</CollectionNotice>

            <MathCaptcha v-model:id="f.captchaId" v-model:answer="f.captchaAnswer" :error="e.captchaAnswer" :refresh-key="captchaKey" />

            <div class="flex gap-3">
                <Button type="button" variant="outline" size="lg" aria-label="Back" @click="step = 0"><ArrowLeft /></Button>
                <Button type="submit" size="lg" class="flex-1" :loading="submitting" loading-text="Creating account">Create account</Button>
            </div>
        </div>
    </form>

    <p class="mt-8 text-center text-sm text-muted-foreground">
        Already have an account?
        <RouterLink to="/login" class="font-semibold text-primary hover:underline">Sign in</RouterLink>
    </p>
</template>
