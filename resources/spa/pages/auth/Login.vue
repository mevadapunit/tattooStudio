<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { ArrowLeft, AtSign, Info, Lock, Store } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { ROLE_HOME, ROLE_LABEL, mmss, passEmail, roleBySlug, safeNext, setUser, takeEmail, useCountdown } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthHeading from '@/components/auth/AuthHeading.vue';
import TwoStepLogin from '@/components/auth/TwoStepLogin.vue';

/** /login?role=admin|sales|artist|studio|customer (tattoome-next components/auth/login-form.tsx). */
const route = useRoute();
const router = useRouter();
const chosen = computed(() => roleBySlug(route.query.role));
const studio = computed(() => Boolean(chosen.value?.studioAdmin));

const form = reactive({ identifier: String(route.query.email ?? ''), password: '', remember: false });
const errors = reactive({ identifier: null, password: null });
const banner = ref(
    route.query.reset
        ? { tone: 'success', text: 'Password updated. Sign in with your new password.' }
        : route.query.expired
          ? { tone: 'warning', text: "You've been signed out. For security, each sign-in lasts 8 hours. Please sign in again." }
          : null,
);
const blockedUntil = ref(null);
const blockedLeft = useCountdown(blockedUntil);
const blocked = computed(() => blockedLeft.value > 0);
const submitting = ref(false);
const passwordInput = ref(null);
const challenge = ref(null);

onMounted(() => {
    const email = takeEmail();
    if (email && !form.identifier) form.identifier = email;
});

function legacyRedirect(v) {
    if (typeof v !== 'string' || !v) return null;
    try {
        const url = new URL(decodeURIComponent(v), window.location.origin);
        return url.origin === window.location.origin ? url.href : null;
    } catch {
        return null;
    }
}

function finish(user) {
    setUser(user);
    if (!studio.value && chosen.value && chosen.value.role !== user.role) toast.info(`Signed in to your ${ROLE_LABEL[user.role]} panel`);
    if (user.twoFactorSetupRequired) return router.replace('/two-step-setup');
    const legacy = legacyRedirect(route.query.redirect);
    if (legacy) return window.location.assign(legacy);
    router.replace(safeNext(route.query.next) ?? ROLE_HOME[user.role] ?? '/');
}

async function submit() {
    errors.identifier = form.identifier.trim() ? null : 'Enter your email or username';
    errors.password = form.password ? null : 'Enter your password';
    if (studio.value && !errors.identifier && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.identifier.trim())) errors.identifier = 'Enter a valid email address';
    if (errors.identifier || errors.password) return;

    banner.value = null;
    submitting.value = true;
    try {
        const res = await api.post('/login', {
            role: chosen.value?.slug ?? null,
            identifier: form.identifier.trim(),
            password: form.password,
            remember: studio.value ? false : form.remember,
        });
        if (res.twoFactorRequired) {
            challenge.value = { challenge: res.challenge, methods: res.methods ?? { app: true, email: true }, emailHint: res.emailHint };
            return;
        }
        finish(res.user);
    } catch (e) {
        if (isApiError(e) && e.code === 'EMAIL_NOT_VERIFIED') {
            passEmail(String(e.meta.email ?? (form.identifier.includes('@') ? form.identifier : '')));
            router.push({ path: '/verify-email', query: { wait: e.meta.retryAfter ?? 60 } });
            return;
        }
        if (isApiError(e) && (e.code === 'ACCOUNT_LOCKED' || e.code === 'RATE_LIMITED') && e.meta.retryAfter) {
            blockedUntil.value = Date.now() + e.meta.retryAfter * 1000;
            banner.value = { tone: 'warning', text: e.message };
            return;
        }
        if (isApiError(e) && (e.fields.email || e.fields.identifier)) errors.identifier = e.fields.email ?? e.fields.identifier;
        banner.value = { tone: 'danger', text: isApiError(e) ? e.fields.email ?? e.fields.password ?? e.message : 'Something went wrong. Please try again.' };
        form.password = '';
        await nextTick();
        passwordInput.value?.focus();
    } finally {
        submitting.value = false;
    }
}

function backToPassword(message, until) {
    challenge.value = null;
    form.password = '';
    if (until) blockedUntil.value = until;
    banner.value = message ? { tone: until ? 'warning' : 'danger', text: message } : null;
}
</script>

<template>
    <TwoStepLogin v-if="challenge" :info="challenge" @signed-in="finish" @back="backToPassword" />

    <template v-else>
        <RouterLink to="/sign-in" class="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-muted-foreground transition-colors hover:text-foreground">
            <ArrowLeft class="size-4" /> All sign-in options
        </RouterLink>

        <div v-if="chosen" class="mb-7 flex items-center gap-4">
            <span :class="['grid size-12 shrink-0 place-items-center rounded-xl', chosen.tint]"><component :is="chosen.icon" class="size-6" /></span>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-[1.75rem]">{{ chosen.title }}</h1>
                <p class="text-sm text-muted-foreground">{{ chosen.description }}</p>
            </div>
        </div>
        <AuthHeading v-else title="Welcome back" subtitle="Sign in to continue to your panel." />

        <form method="post" novalidate class="space-y-5" @submit.prevent="submit">
            <Alert v-if="banner" :tone="banner.tone">
                {{ banner.text }}
                <span v-if="blocked" class="mt-1 block font-semibold tabular-nums">Try again in {{ mmss(blockedLeft) }}</span>
            </Alert>

            <Field :label="studio ? 'Shop / studio email' : 'Email or username'" :error="errors.identifier">
                <template #default="{ id, invalid, describedby }">
                    <Input
                        :id="id"
                        v-model="form.identifier"
                        :invalid="invalid"
                        :aria-describedby="describedby"
                        :type="studio ? 'email' : 'text'"
                        :autocomplete="studio ? 'email' : 'username'"
                        :placeholder="studio ? 'studio@yourshop.com' : 'you@example.com'"
                        autofocus
                    >
                        <template #leading><Store v-if="studio" /><AtSign v-else /></template>
                    </Input>
                </template>
            </Field>

            <Field :label="studio ? 'Studio Admin password' : 'Password'" :error="errors.password">
                <template v-if="!studio" #action>
                    <RouterLink to="/forgot-password" class="text-sm font-semibold text-primary hover:underline">Forgot password?</RouterLink>
                </template>
                <template #default="{ id, invalid, describedby }">
                    <PasswordInput
                        :id="id"
                        ref="passwordInput"
                        v-model="form.password"
                        :invalid="invalid"
                        :aria-describedby="describedby"
                        autocomplete="current-password"
                        placeholder="••••••••"
                    >
                        <template #leading><Lock /></template>
                    </PasswordInput>
                </template>
            </Field>

            <p v-if="studio" class="flex gap-2 rounded-lg bg-muted/60 p-3 text-[13px] leading-relaxed text-muted-foreground">
                <Info class="mt-0.5 size-4 shrink-0" />
                The artist sets the studio email and Studio Admin password in their profile. Ask them if you need it reset.
            </p>
            <label v-else class="flex cursor-pointer select-none items-start gap-2.5 text-sm">
                <input v-model="form.remember" type="checkbox" class="mt-0.5 size-4 rounded border-input accent-[var(--primary)]" />
                <span>
                    Remember me for 30 days
                    <span class="block text-xs text-muted-foreground">No two-step code on this browser. You still enter your password.</span>
                </span>
            </label>

            <Button type="submit" size="lg" class="w-full" :loading="submitting" loading-text="Signing in" :disabled="blocked">
                {{ blocked ? `Locked · ${mmss(blockedLeft)}` : 'Sign in' }}
            </Button>
        </form>

        <p v-if="chosen?.signup" class="mt-8 text-center text-sm text-muted-foreground">
            {{ chosen.signup.label }}
            <RouterLink :to="chosen.signup.to" class="font-semibold text-primary hover:underline">{{ chosen.signup.cta }}</RouterLink>
        </p>
    </template>
</template>
