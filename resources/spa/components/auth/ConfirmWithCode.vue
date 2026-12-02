<script setup>
import { reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { errorFields, useEmailCode } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import SendCodeButton from './SendCodeButton.vue';

/** Password + current code, for turning two-step login off or making new backup codes. */
const props = defineProps({ action: { type: String, default: null } });
const emit = defineEmits(['close', 'done']);
const email = useEmailCode(api.post, toast.success);
const form = reactive({ password: '', code: '' });
const errors = ref({});
const banner = ref(null);
const busy = ref(false);
const open = ref(false);
watch(
    () => props.action,
    (a) => {
        open.value = Boolean(a);
        Object.assign(form, { password: '', code: '' });
        errors.value = {};
        banner.value = null;
    },
    { immediate: true },
);
watch(open, (v) => !v && !busy.value && emit('close'));

async function submit() {
    const next = {};
    if (!form.password) next.password = 'Enter your password';
    if (!form.code.trim()) next.code = 'Enter a code from your app or email, or a backup code';
    errors.value = next;
    banner.value = null;
    if (Object.keys(next).length) return;
    busy.value = true;
    try {
        if (props.action === 'disable') {
            await api.post('/auth/2fa/disable', { password: form.password, code: form.code.trim() });
            emit('done');
        } else {
            const r = await api.post('/auth/2fa/backup-codes', { password: form.password, code: form.code.trim() });
            emit('done', r.backupCodes);
        }
    } catch (e) {
        errors.value = errorFields(e);
        banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <Modal
        v-model:open="open"
        :title="action === 'disable' ? 'Turn off two-step login' : 'Make new backup codes'"
        description="Confirm it's you with your password and a code from your authenticator app, an emailed code, or a backup code."
    >
        <form method="post" novalidate class="space-y-4 pb-6" @submit.prevent="submit">
            <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
            <Field label="Code from your app, your email, or a backup code" :error="errors.code">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="form.code" :invalid="invalid" :aria-describedby="describedby" autocomplete="one-time-code" maxlength="16" autofocus />
                </template>
            </Field>
            <div class="flex flex-wrap items-center gap-2 text-[13px] text-muted-foreground">
                <SendCodeButton :email="email" @error="(m) => (banner = m)" />
                <span v-if="email.sentTo.value">Sent to {{ email.sentTo.value }}</span>
            </div>
            <Field label="Your password" :error="errors.password">
                <template #default="{ id, invalid, describedby }">
                    <PasswordInput :id="id" v-model="form.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="current-password" />
                </template>
            </Field>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" :disabled="busy" @click="emit('close')">Cancel</Button>
                <Button type="submit" :variant="action === 'disable' ? 'danger' : 'primary'" :loading="busy" loading-text="Checking">{{ action === 'disable' ? 'Turn off' : 'Make new codes' }}</Button>
            </div>
        </form>
    </Modal>
</template>
