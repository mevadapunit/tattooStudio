<script setup>
import { computed, onMounted, ref } from 'vue';
import { KeyRound, Mail, ShieldCheck, Smartphone } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth.js';
import { confirmAction } from '@/lib/confirm';
import { fmtDateTime } from '@/lib/format';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import BackupCodesPanel from './BackupCodesPanel.vue';
import ConfirmWithCode from './ConfirmWithCode.vue';
import EmailSetupFlow from './EmailSetupFlow.vue';
import MethodChooser from './MethodChooser.vue';
import TwoFactorSetupFlow from './TwoFactorSetupFlow.vue';

/** Settings card: status, turn on / move to a new app / new backup codes / turn off. */
const user = computed(() => auth.user);
const s = ref(null);
const mode = ref('idle'); // idle | choose | setup | replace | email | add-app | to-email
const cred = ref(null);
const newCodes = ref(null);

async function load() {
    s.value = await api.get('/auth/2fa/status').catch(() => null);
}
onMounted(load);
async function refresh() {
    await Promise.all([load(), auth.load(true)]);
}

const enabled = computed(() => s.value?.enabled ?? Boolean(user.value?.twoFactorEnabled));
const method = computed(() => s.value?.method ?? null);
const required = computed(() => s.value?.required ?? Boolean(user.value?.twoFactorRequired));
const hidden = computed(() => !user.value || user.value.studioAdmin || user.value.impersonating);
const idle = computed(() => mode.value === 'idle' && !newCodes.value);

async function startReplace() {
    if (await confirmAction({ title: 'Move two-step login to a new app?', description: "You'll scan a new QR code. The old app stops working, and you get new backup codes.", confirmLabel: 'Continue' })) mode.value = 'replace';
}
async function askCodes() {
    if (await confirmAction({ title: 'Make new backup codes?', description: 'Your current backup codes stop working right away.', confirmLabel: 'Continue' })) cred.value = 'codes';
}
async function askToEmail() {
    if (await confirmAction({ title: 'Switch to email codes?', description: "Your authenticator app will stop working for TattooMe. Each sign-in we'll email you a code instead.", confirmLabel: 'Continue' })) mode.value = 'to-email';
}
async function askDisable() {
    if (await confirmAction({ title: 'Turn off two-step login?', description: 'Signing in will need only your password. Your account will be less secure.', confirmLabel: 'Continue', tone: 'danger' })) cred.value = 'disable';
}
function flowDone() {
    mode.value = 'idle';
    refresh();
}
function credDone(codes) {
    const was = cred.value;
    cred.value = null;
    if (was === 'disable') {
        toast.success('Two-step login is off');
        refresh();
    } else if (codes) {
        toast.success('New backup codes made. The old ones no longer work.');
        newCodes.value = codes;
        refresh();
    }
}
</script>

<template>
    <section v-if="!hidden" class="card p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="flex flex-wrap items-center gap-2 text-[15px] font-semibold">
                    Two-step login
                    <Badge v-if="enabled" tone="success" dot>On</Badge>
                    <Badge v-else :tone="required ? 'danger' : 'neutral'" dot>Off</Badge>
                    <Badge v-if="required" tone="info">Required for your role</Badge>
                </h2>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    After your password, sign-in asks for a 6-digit code from an authenticator app or from your email, so a stolen password isn't enough.
                </p>
                <p v-if="enabled && s" class="mt-1 text-[13px] text-muted-foreground">
                    Using: <strong class="font-semibold text-foreground">{{ method === 'app' ? 'Authenticator app (email codes also work)' : `Email codes to ${s.emailHint}` }}</strong> · On since
                    {{ s.enabledAt ? fmtDateTime(s.enabledAt) : '—' }} · {{ s.backupCodesLeft }} backup code{{ s.backupCodesLeft === 1 ? '' : 's' }} left
                </p>
            </div>
            <div v-if="idle" class="flex flex-wrap gap-2">
                <Button v-if="!enabled" @click="mode = 'choose'"><ShieldCheck /> Turn on</Button>
                <template v-else>
                    <Button variant="outline" size="sm" @click="askCodes"><KeyRound /> New backup codes</Button>
                    <template v-if="method === 'app'">
                        <Button variant="outline" size="sm" @click="startReplace"><Smartphone /> Move to a new app</Button>
                        <Button variant="outline" size="sm" @click="askToEmail"><Mail /> Use email codes only</Button>
                    </template>
                    <Button v-else variant="outline" size="sm" @click="mode = 'add-app'"><Smartphone /> Use an authenticator app</Button>
                    <Button v-if="!required" variant="outline" size="sm" @click="askDisable">Turn off</Button>
                </template>
            </div>
        </div>

        <p v-if="enabled && required && idle" class="mt-3 text-[13px] text-muted-foreground">
            Two-step login can't be turned off for your role. Lost your phone? Sign in with an emailed code or a backup code, then move it to a new app.
        </p>
        <Alert v-if="enabled && s && s.backupCodesLeft <= 3 && idle" tone="warning" class="mt-4">
            Only {{ s.backupCodesLeft }} backup code{{ s.backupCodesLeft === 1 ? '' : 's' }} left. Make new ones so you don't get locked out.
        </Alert>

        <div v-if="mode === 'choose'" class="mt-5 space-y-3 border-t pt-5">
            <p class="text-sm font-medium">How do you want to get your sign-in codes?</p>
            <MethodChooser :email-hint="s?.emailHint" @pick="(m) => (mode = m === 'app' ? 'setup' : 'email')" />
            <Button variant="outline" size="sm" @click="mode = 'idle'">Cancel</Button>
        </div>
        <div v-if="mode === 'setup' || mode === 'replace' || mode === 'add-app'" class="mt-5 border-t pt-5">
            <TwoFactorSetupFlow :replacing="mode === 'replace'" @cancel="mode = 'idle'" @done="flowDone" />
        </div>
        <div v-if="mode === 'email' || mode === 'to-email'" class="mt-5 border-t pt-5">
            <EmailSetupFlow :removing-app="mode === 'to-email'" :email-hint="s?.emailHint" @cancel="mode = 'idle'" @done="flowDone" />
        </div>
        <div v-if="newCodes" class="mt-5 border-t pt-5">
            <BackupCodesPanel :codes="newCodes" @done="(newCodes = null), refresh()" />
        </div>

        <ConfirmWithCode :action="cred" @close="cred = null" @done="credDone" />
    </section>
</template>
