<script setup>
import { ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { MailCheck } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { ROLE_HOME, maskEmail, peekEmail, setUser, takeEmail } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import AuthHeading from '@/components/auth/AuthHeading.vue';
import OtpInput from '@/components/auth/OtpInput.vue';
import ResendButton from '@/components/auth/ResendButton.vue';

/** /verify-email: 6-digit code from sign-up or an unverified sign-in (tattoome-next verify-email-form.tsx). */
const route = useRoute();
const router = useRouter();
const handed = String(route.query.email ?? '') || peekEmail();
const email = ref(handed);
const editingEmail = ref(!handed);
const code = ref('');
const error = ref(null);
const verifying = ref(false);
const sending = ref(false);
const done = ref(false);
const wait = Number(route.query.wait);
const resendAt = ref(wait > 0 ? Date.now() + wait * 1000 : null);

async function verify(value = code.value) {
    if (value.length !== 6 || verifying.value) return;
    verifying.value = true;
    error.value = null;
    try {
        const { user } = await api.post('/auth/otp/verify-email', { email: email.value, code: value });
        takeEmail();
        done.value = true;
        setUser(user);
        toast.success('Email verified — welcome to TattooMe!');
        setTimeout(() => router.replace(ROLE_HOME[user.role] ?? '/'), 700);
    } catch (e) {
        error.value = isApiError(e) ? e.message : 'Verification failed. Try again.';
        code.value = '';
    } finally {
        verifying.value = false;
    }
}

async function resend() {
    sending.value = true;
    error.value = null;
    try {
        const r = await api.post('/auth/otp/send', { email: email.value, purpose: 'verify_email' });
        resendAt.value = Date.now() + r.resendIn * 1000;
        editingEmail.value = false;
        toast.success(`A new code is on its way to ${maskEmail(email.value)}`);
    } catch (e) {
        if (isApiError(e) && e.meta.retryAfter) resendAt.value = Date.now() + e.meta.retryAfter * 1000;
        error.value = isApiError(e) ? e.fields.email ?? e.message : 'Could not send a new code.';
    } finally {
        sending.value = false;
    }
}

async function askResend() {
    if (await confirmAction({ title: 'Send a new code?', description: `We email a new 6-digit verification code to ${maskEmail(email.value)}.`, confirmLabel: 'Send code' })) resend();
}

function submitEmail() {
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        error.value = 'Enter a valid email address';
        return;
    }
    email.value = email.value.trim().toLowerCase();
    resend();
}
</script>

<template>
    <AuthHeading title="Check your inbox">
        <template #icon><MailCheck /></template>
        <template #subtitle>
            <template v-if="editingEmail">Enter your email and we'll send a 6-digit verification code.</template>
            <template v-else>
                We sent a 6-digit code to <strong class="text-foreground">{{ maskEmail(email) }}</strong>.
                <button type="button" class="font-semibold text-primary hover:underline" @click="editingEmail = true">Change</button>
            </template>
        </template>
    </AuthHeading>

    <form v-if="editingEmail" method="post" class="space-y-5" novalidate @submit.prevent="submitEmail">
        <Field label="Email">
            <template #default="{ id }">
                <Input :id="id" v-model="email" type="email" autocomplete="email" autofocus required />
            </template>
        </Field>
        <Alert v-if="error" tone="danger">{{ error }}</Alert>
        <Button type="submit" size="lg" class="w-full" :loading="sending" loading-text="Sending code">Send code</Button>
    </form>

    <div v-else class="space-y-6">
        <OtpInput v-model="code" :invalid="Boolean(error)" :disabled="verifying || done" autofocus @complete="verify" />
        <Alert v-if="error" tone="danger">{{ error }}</Alert>
        <Alert v-if="done" tone="success">Verified! Taking you to your account…</Alert>
        <Button size="lg" class="w-full" :loading="verifying" loading-text="Verifying" :disabled="code.length !== 6 || done" @click="verify()">Verify email</Button>
        <div class="flex flex-col items-center gap-1 text-sm text-muted-foreground">
            <span>Didn't get it? Check spam, or</span>
            <ResendButton :until="resendAt" :total="60" :sending="sending" @resend="askResend" />
        </div>
    </div>

    <p class="mt-8 text-center text-sm text-muted-foreground">
        <RouterLink to="/login" class="font-semibold text-foreground hover:underline">Back to sign in</RouterLink>
    </p>
</template>
