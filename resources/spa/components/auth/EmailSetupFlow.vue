<script setup>
import { reactive, ref } from 'vue';
import { ShieldCheck } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { errorFields, useEmailCode } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import BackupCodesPanel from './BackupCodesPanel.vue';
import CodeInput from './CodeInput.vue';
import SendCodeButton from './SendCodeButton.vue';

/** Use email codes: send a code, enter it with the password (new backup codes, or just remove the app). */
const props = defineProps({ removingApp: Boolean, emailHint: { type: String, default: null }, cancellable: { type: Boolean, default: true } });
const emit = defineEmits(['cancel', 'done']);
const email = useEmailCode(api.post, toast.success);
const form = reactive({ code: '', password: '' });
const errors = ref({});
const banner = ref(null);
const busy = ref(false);
const result = ref(null);

async function submit() {
    const next = {};
    if (form.code.length !== 6) next.code = 'Enter the 6-digit code we emailed you';
    if (!form.password) next.password = 'Enter your password';
    errors.value = next;
    banner.value = null;
    if (Object.keys(next).length) return;
    busy.value = true;
    try {
        const r = await api.post('/auth/2fa/email/enable', { ...form });
        if (r.backupCodes) {
            toast.success('Two-step login is on');
            result.value = r;
        } else {
            toast.success('Authenticator app removed. Sign-in codes now come by email.');
            emit('done', r.user);
        }
    } catch (e) {
        errors.value = errorFields(e);
        banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
        form.code = '';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <BackupCodesPanel v-if="result" :codes="result.backupCodes" done-label="Finish" @done="emit('done', result.user)" />
    <form v-else method="post" novalidate class="space-y-5" @submit.prevent="submit">
        <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
        <ol class="space-y-5 text-sm">
            <li class="space-y-3">
                <p class="font-medium">1. We'll email a 6-digit code to {{ email.sentTo.value ?? emailHint ?? 'your account email' }}.</p>
                <SendCodeButton :email="email" label="Send the code" @error="(m) => (banner = m)" />
            </li>
            <li class="space-y-3">
                <p class="font-medium">2. Enter the code and your password.</p>
                <div class="grid gap-4 sm:max-w-md">
                    <Field label="Code from your email" :error="errors.code">
                        <template #default="{ id, invalid, describedby }"><CodeInput :id="id" v-model="form.code" :invalid="invalid" :aria-describedby="describedby" /></template>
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
            <Button type="submit" :loading="busy" loading-text="Checking" :disabled="!email.sentTo.value"><ShieldCheck /> {{ removingApp ? 'Use email codes' : 'Turn on' }}</Button>
            <Button v-if="cancellable" type="button" variant="outline" :disabled="busy" @click="emit('cancel')">Cancel</Button>
        </div>
    </form>
</template>
