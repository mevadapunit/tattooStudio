<script setup>
import { computed, reactive, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { Lock, ShieldCheck } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';

/** Landing page of the emailed reset link: /reset-password?code=…&role=artist|customer */
const route = useRoute();
const router = useRouter();
const code = String(route.query.code ?? '');
const role = route.query.role === 'customer' ? 'customer' : 'artist';
const form = reactive({ password: '', confirm: '' });
const errors = reactive({ password: null, confirm: null });
const banner = ref(code ? null : 'This reset link is incomplete. Request a new one.');
const submitting = ref(false);
const strength = computed(() => {
    const p = form.password;
    return [p.length >= 8, /[A-Z]/.test(p) && /[a-z]/.test(p), /\d/.test(p), /[^A-Za-z0-9]/.test(p)].filter(Boolean).length;
});

async function submit() {
    errors.password = form.password.length >= 8 ? null : 'Password must be at least 8 characters.';
    errors.confirm = form.confirm === form.password ? null : 'Passwords do not match.';
    if (errors.password || errors.confirm) return;
    banner.value = null;
    submitting.value = true;
    try {
        await api.post('/reset-password', { code, password: form.password, password_confirmation: form.confirm });
        router.replace({ path: '/login', query: { role, reset: '1' } });
    } catch (e) {
        if (isApiError(e) && e.fields.password) errors.password = e.fields.password;
        else banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="mb-7 space-y-2">
        <div class="mb-4 grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary"><ShieldCheck class="size-6" /></div>
        <h1 class="text-2xl font-semibold tracking-tight sm:text-[1.75rem]">Choose a new password</h1>
        <p class="text-[15px] text-muted-foreground">Use at least 8 characters. A mix of letters, numbers and symbols is stronger.</p>
    </div>

    <form novalidate class="space-y-5" @submit.prevent="submit">
        <Alert v-if="banner" tone="danger">
            {{ banner }}
            <RouterLink :to="{ path: '/forgot-password', query: { role } }" class="mt-1 block font-semibold text-primary hover:underline">Request a new link</RouterLink>
        </Alert>

        <Field label="New password" :error="errors.password">
            <template #default="{ id, invalid, describedby }">
                <PasswordInput :id="id" v-model="form.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" autofocus>
                    <template #leading><Lock /></template>
                </PasswordInput>
                <div class="flex gap-1" aria-hidden="true">
                    <span
                        v-for="i in 4"
                        :key="i"
                        :class="['h-1 flex-1 rounded-full transition-colors', i <= strength ? (strength < 2 ? 'bg-danger' : strength < 4 ? 'bg-warning' : 'bg-success') : 'bg-muted']"
                    />
                </div>
            </template>
        </Field>

        <Field label="Confirm password" :error="errors.confirm">
            <template #default="{ id, invalid, describedby }">
                <PasswordInput :id="id" v-model="form.confirm" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password">
                    <template #leading><Lock /></template>
                </PasswordInput>
            </template>
        </Field>

        <Button type="submit" size="lg" class="w-full" :loading="submitting" loading-text="Saving" :disabled="!code">Save password</Button>
    </form>
</template>
