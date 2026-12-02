<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { CheckCircle2, KeyRound, Link2Off, TimerOff } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { errorFields } from '@/lib/auth/index';
import { cn } from '@/lib/utils';
import Logo from '@/components/brand/Logo.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';
import PasswordStrength from '@/components/auth/PasswordStrength.vue';

/** /set-password/:token: invites for staff-created accounts (tattoome-next components/people/set-password.tsx). */
const route = useRoute();
const token = encodeURIComponent(String(route.params.token ?? ''));
const ROLE_COPY = { ARTIST: 'your TattooMe artist account', SALES: 'your TattooMe sales account', ADMIN: 'your TattooMe admin account', CUSTOMER: 'your TattooMe account' };
const TONE = { success: 'bg-success-soft text-success', danger: 'bg-danger-soft text-danger', warning: 'bg-warning-soft text-warning' };
const invite = ref(null);
const loadError = ref(null);
const loading = ref(true);
const done = ref(null);
const f = reactive({ password: '', confirmPassword: '' });
const errors = ref({});
const saving = ref(false);

async function load() {
    loading.value = true;
    try {
        invite.value = await api.get(`/auth/invites/${token}`);
        loadError.value = null;
    } catch (e) {
        loadError.value = e;
    } finally {
        loading.value = false;
    }
}
onMounted(load);

async function submit() {
    const p = f.password;
    const pe = p.length < 8 ? 'At least 8 characters' : p.length > 72 ? 'At most 72 characters' : !/[a-z]/.test(p) ? 'Add a lowercase letter' : !/[A-Z]/.test(p) ? 'Add an uppercase letter' : !/\d/.test(p) ? 'Add a number' : null;
    errors.value = { password: pe, confirmPassword: !f.confirmPassword ? 'Please re-enter the password' : f.confirmPassword !== p ? 'Passwords do not match' : null };
    if (errors.value.password || errors.value.confirmPassword) return;
    saving.value = true;
    try {
        const r = await api.post(`/auth/invites/${token}`, { ...f });
        toast.success(r.message);
        done.value = r;
    } catch (e) {
        errors.value = errorFields(e);
        toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
        if (isApiError(e) && (e.code === 'NOT_FOUND' || e.code === 'OTP_EXPIRED')) load();
    } finally {
        saving.value = false;
    }
}
const expired = () => isApiError(loadError.value) && loadError.value.code === 'OTP_EXPIRED';
</script>

<template>
    <div class="min-h-dvh bg-background">
        <header class="sticky top-0 z-30 border-b bg-background/80 backdrop-blur-xl">
            <div class="mx-auto flex h-14 max-w-4xl items-center justify-between px-4 sm:px-6">
                <Logo to="/" class="h-5 w-[112px]" />
                <ThemeToggle />
            </div>
        </header>
        <main id="main" class="mx-auto w-full max-w-4xl animate-page px-4 py-8 sm:px-6 sm:py-12">
            <div v-if="done" class="card mx-auto flex max-w-md animate-rise flex-col items-center px-6 py-10 text-center">
                <span :class="cn('grid size-14 animate-pop place-items-center rounded-full', TONE.success)"><CheckCircle2 class="size-7" /></span>
                <h1 class="mt-5 text-2xl font-semibold tracking-tight">You're all set</h1>
                <p class="mt-2 max-w-sm text-sm text-muted-foreground">Your password is saved. Sign in with {{ done.email }} to get started.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-2"><Button size="lg" :to="done.loginUrl">Sign in</Button></div>
            </div>

            <div v-else-if="loading" class="card mx-auto max-w-md space-y-4 p-6" aria-busy="true">
                <Skeleton class="size-11 rounded-xl" />
                <Skeleton class="h-7 w-2/3" />
                <Skeleton class="h-4 w-full" />
                <Skeleton class="h-9 w-full" />
                <Skeleton class="h-9 w-full" />
                <Skeleton class="h-10 w-full" />
            </div>

            <div v-else-if="loadError" class="card mx-auto flex max-w-md animate-rise flex-col items-center px-6 py-10 text-center">
                <span :class="cn('grid size-14 animate-pop place-items-center rounded-full', expired() ? TONE.warning : TONE.danger)">
                    <TimerOff v-if="expired()" class="size-7" />
                    <Link2Off v-else class="size-7" />
                </span>
                <h1 class="mt-5 text-2xl font-semibold tracking-tight">{{ expired() ? 'This link has expired' : "This link can't be used" }}</h1>
                <p class="mt-2 max-w-sm text-sm text-muted-foreground">
                    {{
                        expired()
                            ? 'Set-password links are valid for 7 days. Ask your account manager for a new one, or reset your password yourself.'
                            : 'It may have been used already or replaced by a newer link. If you already set a password, just sign in.'
                    }}
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-2">
                    <Button to="/forgot-password">Reset my password</Button>
                    <Button to="/sign-in" variant="outline">Sign in</Button>
                </div>
            </div>

            <div v-else class="card mx-auto max-w-md animate-rise overflow-hidden">
                <div class="px-6 pt-6">
                    <span class="grid size-11 place-items-center rounded-xl bg-primary-soft text-primary"><KeyRound class="size-5" /></span>
                    <h1 class="mt-4 text-2xl font-semibold tracking-tight">Hi {{ invite.name.split(' ')[0] }}, set your password</h1>
                    <p class="mt-1.5 text-sm text-muted-foreground">Choose a password to finish setting up {{ ROLE_COPY[invite.role] ?? 'your account' }}.</p>
                </div>
                <form method="post" novalidate class="space-y-4 px-6 py-6" @submit.prevent="submit">
                    <Field label="Email">
                        <template #default="{ id }"><Input :id="id" :model-value="invite.email" readonly disabled autocomplete="username" /></template>
                    </Field>
                    <Field label="New password" :error="errors.password">
                        <template #default="{ id, invalid, describedby }">
                            <PasswordInput :id="id" v-model="f.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" autofocus />
                            <PasswordStrength :value="f.password" />
                        </template>
                    </Field>
                    <Field label="Confirm password" :error="errors.confirmPassword">
                        <template #default="{ id, invalid, describedby }">
                            <PasswordInput :id="id" v-model="f.confirmPassword" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" />
                        </template>
                    </Field>
                    <Button type="submit" size="lg" class="w-full" :loading="saving" loading-text="Saving password">Set password</Button>
                </form>
            </div>
        </main>
    </div>
</template>
