<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { CheckCircle2, Mail, Send, TriangleAlert } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { errorFields } from '@/lib/auth/index';
import { cn } from '@/lib/utils';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Switch from '@/components/ui/Switch.vue';
import SwitchRow from '@/components/ui/SwitchRow.vue';

/** Admin › Settings › Email (SMTP), with a test send (tattoome-next components/settings/mail-settings.tsx). */
const PRESETS = [
    { label: 'Gmail', host: 'smtp.gmail.com', port: 587, secure: false },
    { label: 'Outlook / 365', host: 'smtp.office365.com', port: 587, secure: false },
    { label: 'Yahoo', host: 'smtp.mail.yahoo.com', port: 465, secure: true },
    { label: 'Zoho', host: 'smtp.zoho.com', port: 465, secure: true },
];
const data = ref(null);
const f = reactive({ enabled: false, host: '', port: 587, secure: false, user: '', password: '', fromAddress: '', fromName: 'TattooMe' });
const errors = ref({});
const hasPassword = ref(false);
const saving = ref(false);
const testTo = ref('');
const testing = ref(false);
const result = ref(null);

async function load() {
    const d = await api.get('/admin/mail-settings');
    data.value = d;
    const s = d.settings ?? { ...d.fallback, enabled: false, hasPassword: false };
    Object.assign(f, { enabled: s.enabled, host: s.host, port: s.port, secure: s.secure, user: s.user, password: '', fromAddress: s.fromAddress, fromName: s.fromName });
    hasPassword.value = Boolean(d.settings?.hasPassword);
}
onMounted(load);

function validate() {
    const e = {};
    if (f.enabled && !f.host.trim()) e.host = 'Enter the SMTP server';
    const port = Number(f.port);
    if (!Number.isInteger(port) || port < 1 || port > 65535) e.port = 'Enter a port between 1 and 65535';
    if (!f.fromAddress.trim()) e.fromAddress = 'Enter the sender email';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.fromAddress.trim())) e.fromAddress = 'Enter a valid email address';
    if (!f.fromName.trim()) e.fromName = 'Enter the sender name';
    errors.value = e;
    return !Object.keys(e).length;
}
const payload = () => ({ ...f, port: Number(f.port) });

async function save() {
    if (!validate()) return;
    saving.value = true;
    try {
        const r = await api.put('/admin/mail-settings', payload());
        toast.success(r.message);
        await load();
    } catch (e) {
        errors.value = errorFields(e);
        toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
    } finally {
        saving.value = false;
    }
}
async function test() {
    result.value = null;
    if (!validate()) return;
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(testTo.value.trim())) {
        result.value = { ok: false, message: 'Enter the email address to send the test to.' };
        return;
    }
    testing.value = true;
    try {
        result.value = await api.post('/admin/mail-settings/test', { ...payload(), to: testTo.value.trim() });
    } catch (e) {
        errors.value = errorFields(e);
        result.value = { ok: false, message: isApiError(e) ? e.message : 'Something went wrong. Please try again.' };
    } finally {
        testing.value = false;
    }
}
function preset(p) {
    Object.assign(f, { host: p.host, port: p.port, secure: p.secure });
}
const enabledDescription = computed(() => (f.enabled ? 'Emails are sent with the settings below.' : "Off: emails use the server's default settings (shown below)."));
</script>

<template>
    <Skeleton v-if="!data" class="h-96 rounded-2xl" />
    <section v-else class="card p-5 sm:p-6" aria-labelledby="smtp-title">
        <div class="flex items-start gap-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><Mail class="size-5" /></span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="smtp-title" class="text-base font-semibold">Email (SMTP)</h2>
                    <Badge v-if="data.settings?.enabled" tone="success">Using these settings</Badge>
                    <Badge v-else>Using server default</Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">The mail server every TattooMe email is sent from. Changes apply to new emails within 15 seconds, no restart needed.</p>
            </div>
        </div>

        <form method="post" novalidate class="mt-5 space-y-5" @submit.prevent="save">
            <div class="rounded-xl border px-4">
                <SwitchRow v-model="f.enabled" title="Use these SMTP settings" :description="enabledDescription" />
            </div>

            <fieldset :disabled="!f.enabled" :class="cn('space-y-4 transition-opacity', !f.enabled && 'opacity-60')">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-muted-foreground">Quick fill:</span>
                    <Button v-for="p in PRESETS" :key="p.label" type="button" size="xs" variant="outline" @click="preset(p)">{{ p.label }}</Button>
                </div>
                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_8rem_auto] sm:items-start">
                    <Field label="SMTP server" required :error="errors.host">
                        <template #default="{ id, invalid, describedby }"><Input :id="id" v-model="f.host" :invalid="invalid" :aria-describedby="describedby" placeholder="smtp.gmail.com" autocomplete="off" /></template>
                    </Field>
                    <Field label="Port" required :error="errors.port">
                        <template #default="{ id, invalid, describedby }">
                            <Input :id="id" :model-value="String(f.port)" :invalid="invalid" :aria-describedby="describedby" type="number" inputmode="numeric" min="1" max="65535" step="1" @update:model-value="(v) => (f.port = v)" />
                        </template>
                    </Field>
                    <Field label="SSL/TLS" hint="On for 465">
                        <template #default>
                            <div class="flex h-10 items-center"><Switch v-model="f.secure" aria-label="Use SSL/TLS" /></div>
                        </template>
                    </Field>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field label="Username" :error="errors.user" hint="Usually the full email address.">
                        <template #default="{ id, invalid, describedby }"><Input :id="id" v-model="f.user" :invalid="invalid" :aria-describedby="describedby" autocomplete="off" /></template>
                    </Field>
                    <Field label="Password" :error="errors.password" :hint="hasPassword ? 'Saved. Leave blank to keep it.' : 'For Gmail, use an App Password.'">
                        <template #default="{ id, invalid, describedby }">
                            <PasswordInput :id="id" v-model="f.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" :placeholder="hasPassword ? '••••••••' : ''" maxlength="500" />
                        </template>
                    </Field>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field label="From email" required :error="errors.fromAddress" hint="Most servers only allow your own address here.">
                        <template #default="{ id, invalid, describedby }"><Input :id="id" v-model="f.fromAddress" :invalid="invalid" :aria-describedby="describedby" type="email" /></template>
                    </Field>
                    <Field label="From name" required :error="errors.fromName">
                        <template #default="{ id, invalid, describedby }"><Input :id="id" v-model="f.fromName" :invalid="invalid" :aria-describedby="describedby" maxlength="120" /></template>
                    </Field>
                </div>
            </fieldset>

            <div class="rounded-xl border bg-muted/30 p-4">
                <p class="text-sm font-medium">Send a test email</p>
                <p class="mt-0.5 text-[13px] text-muted-foreground">Checks the settings above (saved or not) by signing in to the server and sending a real email.</p>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                    <Input v-model="testTo" type="email" placeholder="you@gmail.com" aria-label="Send the test email to" class="sm:max-w-sm" />
                    <Button type="button" variant="outline" :loading="testing" loading-text="Sending…" @click="test"><Send /> Send test</Button>
                </div>
                <p v-if="result" role="status" :class="cn('mt-3 flex gap-2 break-words rounded-lg p-3 text-[13px]', result.ok ? 'bg-success-soft text-success' : 'bg-danger-soft text-danger')">
                    <CheckCircle2 v-if="result.ok" class="mt-0.5 size-4 shrink-0" />
                    <TriangleAlert v-else class="mt-0.5 size-4 shrink-0" />
                    <span class="min-w-0">{{ result.message }}</span>
                </p>
            </div>

            <div class="flex justify-end">
                <Button type="submit" :loading="saving" loading-text="Saving…">Save email settings</Button>
            </div>
        </form>
    </section>
</template>
