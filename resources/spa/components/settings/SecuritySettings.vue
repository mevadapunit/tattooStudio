<script setup>
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { auth } from '@/lib/auth.js';
import { errorFields } from '@/lib/auth/index';
import PageHeader from '@/components/data/PageHeader.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import ThemeSwitch from '@/components/ui/ThemeSwitch.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import PasswordStrength from '@/components/auth/PasswordStrength.vue';
import TwoFactorSettings from '@/components/auth/TwoFactorSettings.vue';
import MailSettingsCard from './MailSettingsCard.vue';
import SignedInDevices from './SignedInDevices.vue';

/** Settings in every panel (tattoome-next components/settings/security-settings.tsx). */
const user = computed(() => auth.user);
// The money module's "Card payments" card, when it exists (artists only, not the front desk).
const cardPayments = Object.values(import.meta.glob('../money/CardPaymentsSettings.vue', { eager: true }))[0]?.default ?? null;

const pw = reactive({ currentPassword: '', password: '', confirmPassword: '' });
const errors = ref({});
const saving = ref(false);
const devicesKey = ref(0);

function validate() {
    const p = pw.password;
    const e = {};
    if (!pw.currentPassword) e.currentPassword = 'Enter your current password';
    const pe = p.length < 8 ? 'At least 8 characters' : p.length > 72 ? 'At most 72 characters' : !/[a-z]/.test(p) ? 'Add a lowercase letter' : !/[A-Z]/.test(p) ? 'Add an uppercase letter' : !/\d/.test(p) ? 'Add a number' : null;
    if (pe) e.password = pe;
    if (pw.confirmPassword !== p) e.confirmPassword = 'Passwords do not match';
    errors.value = e;
    return !Object.keys(e).length;
}
async function changePassword() {
    if (!validate()) return;
    saving.value = true;
    try {
        await api.post('/auth/password/change', { ...pw });
        toast.success('Password updated. Other devices were signed out.');
        Object.assign(pw, { currentPassword: '', password: '', confirmPassword: '' });
        devicesKey.value++;
    } catch (e) {
        errors.value = errorFields(e);
        toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="max-w-5xl">
        <PageHeader title="Settings" description="Your account, security and appearance." />

        <div class="space-y-6">
            <component :is="cardPayments" v-if="cardPayments && user?.role === 'ARTIST' && !user.studioAdmin" />

            <section class="card p-5 sm:p-6">
                <div class="flex items-center gap-4">
                    <UserAvatar v-if="user" :name="user.name" :src="user.avatarUrl" class="size-14" />
                    <Skeleton v-else class="size-14 rounded-full" />
                    <div class="min-w-0">
                        <div class="truncate text-base font-semibold">{{ user?.name }}</div>
                        <p class="truncate text-sm text-muted-foreground">{{ user?.email }}</p>
                    </div>
                </div>
            </section>

            <MailSettingsCard v-if="user?.role === 'ADMIN'" />

            <section class="card p-5 sm:p-6">
                <h2 class="text-[15px] font-semibold">Appearance</h2>
                <div class="mt-4 flex items-center justify-between gap-4">
                    <p class="text-sm text-muted-foreground">Choose light, dark, or follow your device.</p>
                    <ThemeSwitch />
                </div>
            </section>

            <section v-if="!user?.studioAdmin" class="card p-5 sm:p-6">
                <h2 class="text-[15px] font-semibold">Change password</h2>
                <p class="mt-1 text-sm text-muted-foreground">You'll stay signed in here; every other device is signed out.</p>
                <form method="post" novalidate class="mt-5 grid gap-4 sm:max-w-md" @submit.prevent="changePassword">
                    <Field label="Current password" :error="errors.currentPassword">
                        <template #default="{ id, invalid, describedby }">
                            <PasswordInput :id="id" v-model="pw.currentPassword" :invalid="invalid" :aria-describedby="describedby" autocomplete="current-password" />
                        </template>
                    </Field>
                    <Field label="New password" :error="errors.password">
                        <template #default="{ id, invalid, describedby }">
                            <PasswordInput :id="id" v-model="pw.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" />
                            <PasswordStrength :value="pw.password" />
                        </template>
                    </Field>
                    <Field label="Confirm new password" :error="errors.confirmPassword">
                        <template #default="{ id, invalid, describedby }">
                            <PasswordInput :id="id" v-model="pw.confirmPassword" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" />
                        </template>
                    </Field>
                    <div><Button type="submit" :loading="saving" loading-text="Updating">Update password</Button></div>
                </form>
            </section>

            <TwoFactorSettings />

            <SignedInDevices v-if="!user?.studioAdmin" :key="devicesKey" />
        </div>
    </div>
</template>
