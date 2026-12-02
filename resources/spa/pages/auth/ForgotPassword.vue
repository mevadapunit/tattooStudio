<script setup>
import { reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ArrowLeft, KeyRound, Mail } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { errorFields, passEmail } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthHeading from '@/components/auth/AuthHeading.vue';
import MathCaptcha from '@/components/auth/MathCaptcha.vue';
import OtpInput from '@/components/auth/OtpInput.vue';
import PasswordStrength from '@/components/auth/PasswordStrength.vue';
import ResendButton from '@/components/auth/ResendButton.vue';

/** Reset by emailed code, every role (tattoome-next components/auth/forgot-password-form.tsx). */
const router = useRouter();
const step = ref('email');
const resendAt = ref(null);
const sending = ref(false);
const banner = ref(null);
const captchaKey = ref(0);
const req = reactive({ email: '', captchaId: '', captchaAnswer: '' });
const reqErr = reactive({ email: null, captcha: null });
const reset = reactive({ email: '', code: '', password: '', confirmPassword: '' });
const errs = reactive({ code: null, password: null, confirmPassword: null });
const saving = ref(false);
const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

async function requestCode() {
    reqErr.email = EMAIL_RE.test(req.email.trim()) ? null : 'Enter a valid email address';
    reqErr.captcha = !req.captchaId ? 'Please wait for the security question to load' : /^\d{1,2}$/.test(req.captchaAnswer) ? null : 'Please answer the security question';
    if (reqErr.email || reqErr.captcha) return;
    const email = req.email.trim().toLowerCase();
    sending.value = true;
    banner.value = null;
    try {
        const r = await api.post('/auth/password/forgot', { email, captchaId: req.captchaId, captchaAnswer: req.captchaAnswer });
        resendAt.value = Date.now() + r.resendIn * 1000;
        reset.email = email;
        step.value = 'reset';
        toast.success('If that email has an account, a reset code is on its way.');
    } catch (e) {
        if (isApiError(e) && e.code === 'RATE_LIMITED' && e.meta.retryAfter) {
            resendAt.value = Date.now() + e.meta.retryAfter * 1000;
            reset.email = email;
            step.value = 'reset';
            return;
        }
        const f = errorFields(e);
        reqErr.email = f.email ?? null;
        reqErr.captcha = f.captchaAnswer ?? f.captchaId ?? null;
        banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
        captchaKey.value++;
    } finally {
        sending.value = false;
    }
}

function validateReset() {
    const p = reset.password;
    errs.code = /^\d{6}$/.test(reset.code) ? null : 'Enter the 6-digit code';
    errs.password =
        p.length < 8 ? 'At least 8 characters' : p.length > 72 ? 'At most 72 characters' : !/[a-z]/.test(p) ? 'Add a lowercase letter' : !/[A-Z]/.test(p) ? 'Add an uppercase letter' : !/\d/.test(p) ? 'Add a number' : null;
    errs.confirmPassword = reset.confirmPassword === p ? null : 'Passwords do not match';
    return !errs.code && !errs.password && !errs.confirmPassword;
}

async function onReset() {
    if (!validateReset()) return;
    banner.value = null;
    saving.value = true;
    try {
        await api.post('/auth/password/reset', { ...reset });
        toast.success('Password updated');
        passEmail(reset.email);
        router.replace({ path: '/login', query: { reset: '1' } });
    } catch (e) {
        const f = errorFields(e);
        Object.assign(errs, { code: f.code ?? null, password: f.password ?? null, confirmPassword: f.confirmPassword ?? null });
        banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
        if (isApiError(e) && (e.code === 'OTP_INVALID' || e.code === 'OTP_EXPIRED')) reset.code = '';
    } finally {
        saving.value = false;
    }
}

function backToEmail() {
    req.email = reset.email;
    banner.value = null;
    step.value = 'email';
    captchaKey.value++;
}
function resend() {
    backToEmail();
    toast.info('Answer the security question to get a new code.');
}
</script>

<template>
    <template v-if="step === 'email'">
        <AuthHeading title="Reset your password" subtitle="Enter the email on your account and we'll send you a 6-digit code.">
            <template #icon><KeyRound /></template>
        </AuthHeading>
        <form method="post" novalidate class="space-y-5" @submit.prevent="requestCode">
            <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
            <Field label="Email" :error="reqErr.email">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="req.email" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="email" placeholder="you@example.com" autofocus>
                        <template #leading><Mail /></template>
                    </Input>
                </template>
            </Field>
            <MathCaptcha v-model:id="req.captchaId" v-model:answer="req.captchaAnswer" :error="reqErr.captcha" :refresh-key="captchaKey" />
            <Button type="submit" size="lg" class="w-full" :loading="sending" loading-text="Sending code">Send reset code</Button>
        </form>
    </template>

    <template v-else>
        <AuthHeading title="Enter code & new password">
            <template #icon><KeyRound /></template>
            <template #subtitle>
                Code sent to <strong class="text-foreground">{{ reset.email }}</strong>.
                <button type="button" class="font-semibold text-primary hover:underline" @click="backToEmail">Change</button>
            </template>
        </AuthHeading>
        <form method="post" novalidate class="space-y-5" @submit.prevent="onReset">
            <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
            <div class="space-y-2">
                <OtpInput v-model="reset.code" :invalid="Boolean(errs.code)" autofocus />
                <p v-if="errs.code" class="text-center text-[13px] font-medium text-danger">{{ errs.code }}</p>
                <div class="flex justify-center"><ResendButton :until="resendAt" :total="60" :sending="sending" @resend="resend" /></div>
            </div>
            <Field label="New password" :error="errs.password">
                <template #default="{ id, invalid, describedby }">
                    <PasswordInput :id="id" v-model="reset.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" />
                    <PasswordStrength :value="reset.password" />
                </template>
            </Field>
            <Field label="Confirm new password" :error="errs.confirmPassword">
                <template #default="{ id, invalid, describedby }">
                    <PasswordInput :id="id" v-model="reset.confirmPassword" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" />
                </template>
            </Field>
            <Button type="submit" size="lg" class="w-full" :loading="saving" loading-text="Updating password">Update password</Button>
        </form>
    </template>

    <p class="mt-8 text-center text-sm">
        <RouterLink to="/login" class="inline-flex items-center gap-1.5 font-semibold text-muted-foreground hover:text-foreground"><ArrowLeft class="size-4" /> Back to sign in</RouterLink>
    </p>
</template>
