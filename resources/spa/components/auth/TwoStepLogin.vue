<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { ArrowLeft, KeyRound, Mail, ShieldCheck, Smartphone } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { mmss, useCountdown } from '@/lib/auth/index';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import AuthHeading from './AuthHeading.vue';

/**
 * Second sign-in step: a 6-digit code from the authenticator app, a code we email, or a backup code.
 * Email-only accounts get their code sent straight away. Emits signed-in(user) or back(message?, until?).
 */
const props = defineProps({ info: { type: Object, required: true } });
const emit = defineEmits(['signedIn', 'back']);
const methods = props.info.methods ?? { app: true, email: true };
const mode = ref(methods.app ? 'app' : 'email');
const code = ref('');
const error = ref(null);
const busy = ref(false);
const sending = ref(false);
const sentTo = ref(null);
const resendAt = ref(null);
const resendLeft = useCountdown(resendAt);
const backup = computed(() => mode.value === 'backup');

function backOnFatal(err) {
    if (isApiError(err) && ['OTP_EXPIRED', 'ACCOUNT_LOCKED', 'ACCOUNT_BLOCKED'].includes(err.code)) {
        emit('back', err.message, err.code === 'ACCOUNT_LOCKED' && err.meta.retryAfter ? Date.now() + err.meta.retryAfter * 1000 : undefined);
        return true;
    }
    return false;
}

async function sendEmail() {
    sending.value = true;
    error.value = null;
    try {
        const r = await api.post('/auth/login/2fa/email', { challenge: props.info.challenge });
        sentTo.value = r.sentTo;
        resendAt.value = Date.now() + r.resendIn * 1000;
        toast.success(`Code sent to ${r.sentTo}`);
    } catch (err) {
        if (backOnFatal(err)) return;
        if (isApiError(err) && err.code === 'RATE_LIMITED' && err.meta.retryAfter) resendAt.value = Date.now() + err.meta.retryAfter * 1000;
        error.value = isApiError(err) ? err.message : "Couldn't send the code. Please try again.";
    } finally {
        sending.value = false;
    }
}
const codeInput = ref(null);
const focusCode = () => nextTick(() => codeInput.value?.focus());
onMounted(() => {
    focusCode();
    if (!methods.app) sendEmail();
});
watch(mode, focusCode);

function switchTo(next) {
    mode.value = next;
    code.value = '';
    error.value = null;
    if (next === 'email' && !sentTo.value && resendLeft.value <= 0) sendEmail();
}
function onCode(v) {
    code.value = backup.value ? v : v.replace(/\D/g, '').slice(0, 6);
}

async function submit() {
    const clean = backup.value ? code.value.trim() : code.value.replace(/\D/g, '');
    if (backup.value ? !/^[a-z0-9]{4}-?[a-z0-9]{4}$/i.test(clean.replace(/\s+/g, '')) : clean.length !== 6) {
        error.value = backup.value ? 'Enter one of your backup codes, like abcd-2345' : 'Enter the 6-digit code';
        return;
    }
    error.value = null;
    busy.value = true;
    try {
        const r = await api.post('/auth/login/2fa', { challenge: props.info.challenge, code: clean });
        if (typeof r.backupCodesLeft === 'number') {
            const n = r.backupCodesLeft;
            if (n <= 3) toast.warning(`${n} backup code${n === 1 ? '' : 's'} left`, { description: 'Make new ones in Settings › Two-step login.' });
            else toast.info(`Backup code used. ${n} left.`);
        }
        emit('signedIn', r.user);
    } catch (err) {
        busy.value = false;
        code.value = '';
        if (backOnFatal(err)) return;
        error.value = isApiError(err) ? (err.fields.code && err.code !== 'OTP_INVALID' ? err.fields.code : err.message) : 'Something went wrong. Please try again.';
    }
}

const subtitle = computed(() =>
    mode.value === 'backup'
        ? 'Enter one of the backup codes you saved when you turned on two-step login.'
        : mode.value === 'email'
          ? sentTo.value
              ? `We emailed a 6-digit code to ${sentTo.value}. It works for 10 minutes.`
              : sending.value
                ? 'Sending a code to your email…'
                : `We'll email a 6-digit code to ${props.info.emailHint ?? 'your account email'}.`
          : 'Enter the 6-digit code from your authenticator app.',
);
const others = computed(() => [
    ...(methods.app && mode.value !== 'app' ? [{ mode: 'app', label: 'Use authenticator app', icon: Smartphone }] : []),
    ...(methods.email && mode.value !== 'email' ? [{ mode: 'email', label: 'Email me a code', icon: Mail }] : []),
    ...(mode.value !== 'backup' ? [{ mode: 'backup', label: 'Use a backup code', icon: KeyRound }] : []),
]);
</script>

<template>
    <button type="button" class="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-muted-foreground transition-colors hover:text-foreground" @click="emit('back')">
        <ArrowLeft class="size-4" /> Back
    </button>
    <AuthHeading title="Two-step login" :subtitle="subtitle">
        <template #icon><Mail v-if="mode === 'email'" /><ShieldCheck v-else /></template>
    </AuthHeading>
    <form method="post" novalidate class="space-y-5" @submit.prevent="submit">
        <Field :label="backup ? 'Backup code' : mode === 'email' ? 'Code from your email' : '6-digit code'" :error="error">
            <template #default="{ id, invalid, describedby }">
                <Input
                    v-if="backup"
                    :id="id"
                    ref="codeInput"
                    key="backup"
                    :model-value="code"
                    :invalid="invalid"
                    :aria-describedby="describedby"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                    maxlength="16"
                    placeholder="abcd-2345"
                    class="font-mono"
                    autofocus
                    @update:model-value="onCode"
                />
                <Input
                    v-else
                    :id="id"
                    :key="mode"
                    ref="codeInput"
                    :model-value="code"
                    :invalid="invalid"
                    :aria-describedby="describedby"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    autocomplete="one-time-code"
                    maxlength="6"
                    placeholder="123456"
                    class="font-mono text-lg tracking-[0.3em]"
                    autofocus
                    @update:model-value="onCode"
                />
            </template>
        </Field>
        <Button type="submit" size="lg" class="w-full" :loading="busy" loading-text="Checking">Verify and sign in</Button>
        <p v-if="mode === 'email'" class="text-center text-sm text-muted-foreground">
            Didn't get it? Check spam, or
            <span v-if="resendLeft > 0" class="tabular">send again in {{ mmss(resendLeft) }}</span>
            <button v-else type="button" class="font-semibold text-primary hover:underline disabled:opacity-60" :disabled="sending" @click="sendEmail">
                {{ sending ? 'sending…' : sentTo ? 'send a new code' : 'send the code' }}
            </button>
        </p>
    </form>
    <div v-if="others.length" class="mt-6">
        <div class="mb-3 flex items-center gap-3 text-xs font-medium uppercase tracking-wide text-muted-foreground">
            <span class="h-px flex-1 bg-border" /> or <span class="h-px flex-1 bg-border" />
        </div>
        <div class="grid gap-2">
            <Button v-for="o in others" :key="o.mode" type="button" variant="outline" class="w-full" :disabled="busy" @click="switchTo(o.mode)">
                <component :is="o.icon" /> {{ o.label }}
            </Button>
        </div>
    </div>
</template>
