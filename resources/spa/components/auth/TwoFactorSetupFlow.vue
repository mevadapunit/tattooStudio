<script setup>
import { onMounted, reactive, ref } from 'vue';
import { Copy, ShieldCheck } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { copyText, errorFields } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import BackupCodesPanel from './BackupCodesPanel.vue';
import CodeInput from './CodeInput.vue';
import QrCode from './QrCode.vue';

/** Turn on (or move to a new app): QR + key, code from the app and password; then the backup codes. */
const props = defineProps({ replacing: Boolean, cancellable: { type: Boolean, default: true } });
const emit = defineEmits(['cancel', 'done']);
const setup = ref(null);
const loadError = ref(null);
const form = reactive({ code: '', currentCode: '', password: '' });
const errors = ref({});
const banner = ref(null);
const busy = ref(false);
const result = ref(null);

async function start() {
    setup.value = null;
    loadError.value = null;
    try {
        setup.value = await api.post('/auth/2fa/setup');
    } catch (e) {
        loadError.value = isApiError(e) ? e.message : "Couldn't start the setup.";
    }
}
onMounted(start);

const groupKey = (s) => s.match(/.{1,4}/g)?.join(' ') ?? s;
async function copyKey() {
    await copyText(setup.value.secret);
    toast.success('Key copied');
}

async function submit() {
    const next = {};
    if (form.code.length !== 6) next.code = 'Enter the 6-digit code from your app';
    if (!form.password) next.password = 'Enter your password';
    if (props.replacing && !form.currentCode.trim()) next.currentCode = 'Enter a code from your current app or a backup code';
    errors.value = next;
    banner.value = null;
    if (Object.keys(next).length) return;
    busy.value = true;
    try {
        const r = await api.post('/auth/2fa/enable', { code: form.code, password: form.password, ...(props.replacing ? { currentCode: form.currentCode.trim() } : {}) });
        result.value = r;
        toast.success(props.replacing ? 'Two-step login moved to your new app' : 'Two-step login is on');
    } catch (e) {
        errors.value = errorFields(e);
        banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
        form.code = '';
        if (isApiError(e) && e.code === 'OTP_EXPIRED') start();
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <BackupCodesPanel v-if="result" :codes="result.backupCodes" :done-label="replacing ? 'Done' : 'Finish'" @done="emit('done', result.user)" />
    <Skeleton v-else-if="!setup && !loadError" class="h-72 w-full" />
    <Alert v-else-if="loadError" tone="danger">
        {{ loadError }}
        <Button size="sm" variant="outline" class="mt-2" @click="start">Try again</Button>
    </Alert>
    <form v-else method="post" novalidate class="space-y-5" @submit.prevent="submit">
        <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
        <ol class="space-y-5 text-sm">
            <li class="space-y-3">
                <p class="font-medium">1. Scan this QR code with an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password, Authy…).</p>
                <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                    <QrCode :value="setup.otpauthUri" :size="176" label="QR code for your authenticator app" />
                    <div class="min-w-0 space-y-1.5">
                        <p class="text-muted-foreground">Can't scan it? Enter this key in the app instead (time-based):</p>
                        <div class="flex items-center gap-2">
                            <code class="select-all break-all rounded-lg bg-muted px-2.5 py-1.5 font-mono text-[13px] tracking-wider">{{ groupKey(setup.secret) }}</code>
                            <Button type="button" variant="ghost" size="icon-sm" aria-label="Copy key" @click="copyKey"><Copy /></Button>
                        </div>
                    </div>
                </div>
            </li>
            <li class="space-y-3">
                <p class="font-medium">2. Enter the 6-digit code the app shows, and your password.</p>
                <div class="grid gap-4 sm:max-w-md">
                    <Field v-if="replacing" label="Code from your current app (or a backup code)" :error="errors.currentCode">
                        <template #default="{ id, invalid, describedby }">
                            <Input :id="id" v-model="form.currentCode" :invalid="invalid" :aria-describedby="describedby" autocomplete="one-time-code" maxlength="16" />
                        </template>
                    </Field>
                    <Field :label="replacing ? 'Code from the new app' : '6-digit code'" :error="errors.code">
                        <template #default="{ id, invalid, describedby }">
                            <CodeInput :id="id" v-model="form.code" :invalid="invalid" :aria-describedby="describedby" />
                        </template>
                    </Field>
                    <Field label="Your password" :error="errors.password">
                        <template #default="{ id, invalid, describedby }">
                            <PasswordInput :id="id" v-model="form.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="current-password" />
                        </template>
                    </Field>
                </div>
            </li>
        </ol>
        <div class="flex flex-wrap gap-2">
            <Button type="submit" :loading="busy" loading-text="Checking"><ShieldCheck /> {{ replacing ? 'Move to this app' : 'Turn on' }}</Button>
            <Button v-if="cancellable" type="button" variant="outline" :disabled="busy" @click="emit('cancel')">Cancel</Button>
        </div>
    </form>
</template>
