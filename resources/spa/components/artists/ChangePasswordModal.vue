<script setup>
import { watch } from 'vue';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Modal from '@/components/ui/Modal.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrength from '@/components/ui/PasswordStrength.vue';

/** Change an artist's password (tattoome-next ChangePasswordModal). v-model:artist = { id, name } or null. */
const artist = defineModel('artist', { type: Object, default: null });
const form = useForm({ password: '', confirmPassword: '' });
watch(artist, () => form.reset());

const RULE = 'Password must contain at least one uppercase letter, one lowercase letter, one number and one special character';
function validate(v) {
    const e = {};
    if (v.password.length < 8) e.password = 'At least 8 characters';
    else if (v.password.length > 72) e.password = 'At most 72 characters';
    else if (!/[a-z]/.test(v.password)) e.password = 'Add a lowercase letter';
    else if (!/[A-Z]/.test(v.password)) e.password = 'Add an uppercase letter';
    else if (!/\d/.test(v.password)) e.password = 'Add a number';
    else if (!/[^A-Za-z0-9]/.test(v.password)) e.password = RULE;
    if (!v.confirmPassword) e.confirmPassword = 'Please re-enter the password';
    else if (v.password !== v.confirmPassword) e.confirmPassword = 'Password confirmation does not match';
    return e;
}
const save = form.submit(async (v) => {
    const e = validate(v);
    if (Object.keys(e).length) return Object.assign(form.errors, e);
    const res = await api.put(`/artists/${artist.value.id}/password`, v);
    toast.success(res.message ?? 'Password updated.');
    artist.value = null;
});
</script>

<template>
    <Modal :open="Boolean(artist)" title="Change password" :description="artist ? `Set a new password for ${artist.name}. They'll be signed out on all devices.` : null" @update:open="(v) => !v && !form.busy && (artist = null)">
        <form method="post" class="space-y-4" novalidate @submit.prevent="save">
            <Field v-slot="{ id, invalid, describedby }" label="New password" :error="form.errors.password">
                <PasswordInput :id="id" v-model="form.values.password" :invalid="invalid" :aria-describedby="describedby" autocomplete="new-password" autofocus />
                <PasswordStrength :value="form.values.password" />
                <p class="mt-1.5 text-xs text-muted-foreground">8+ characters with an uppercase letter, a lowercase letter, a number and a special character.</p>
            </Field>
            <Field v-slot="{ id, invalid }" label="Confirm password" :error="form.errors.confirmPassword">
                <PasswordInput :id="id" v-model="form.values.confirmPassword" :invalid="invalid" autocomplete="new-password" />
            </Field>
            <button type="submit" class="hidden" />
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="artist = null">Cancel</Button>
            <Button :loading="form.busy" loading-text="Saving" @click="save">Update password</Button>
        </template>
    </Modal>
</template>
