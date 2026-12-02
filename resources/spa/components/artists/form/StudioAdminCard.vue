<script setup>
import { ref } from 'vue';
import { KeyRound } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';

/** Studio Admin (front desk) password: set / change / clear. Saves independently of the form. */
const props = defineProps({ path: { type: String, required: true }, active: Boolean, savedShopEmail: { type: String, default: '' } });
const emit = defineEmits(['changed']);
const isActive = ref(props.active);
const pw = ref('');
const error = ref(null);
const busy = ref(null);

async function save(password) {
    if (password !== null && password.length < 6) return (error.value = 'Studio Admin password must be at least 6 characters.');
    error.value = null;
    busy.value = password === null ? 'clear' : 'save';
    try {
        const r = await api.put(props.path, { password });
        isActive.value = r.studioAdminActive;
        pw.value = '';
        toast.success(r.message);
        emit('changed', r.studioAdminActive);
    } catch (e) {
        error.value = isApiError(e) ? e.fields?.password ?? e.message : 'Something went wrong.';
    } finally {
        busy.value = null;
    }
}
async function clear() {
    if (await confirmAction({ title: 'Remove Studio Admin access?', description: 'The front desk can no longer sign in with the shop email until you set a new password.', confirmLabel: 'Remove access', tone: 'danger' })) save(null);
}
</script>

<template>
    <div class="rounded-xl border bg-muted/20 p-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="flex items-start gap-3">
                <span class="grid size-8 place-items-center rounded-lg bg-card text-muted-foreground ring-1 ring-border"><KeyRound class="size-4" /></span>
                <div>
                    <p class="text-sm font-medium">Studio Admin access</p>
                    <p class="text-xs text-muted-foreground">
                        The front desk signs in with the shop email<template v-if="savedShopEmail"> (<span class="font-medium text-foreground">{{ savedShopEmail }}</span>)</template> and this password. They can only use the dashboard, appointments, calendar and walk-ins.
                    </p>
                </div>
            </div>
            <Badge v-if="isActive" tone="success" dot>Active</Badge>
            <Badge v-else tone="neutral" dot>Not set up</Badge>
        </div>
        <p v-if="!savedShopEmail" class="mt-3 text-xs font-medium text-warning">Save a shop email first; the Studio Admin signs in with it.</p>
        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-start">
            <div class="flex-1">
                <PasswordInput
                    v-model="pw"
                    :placeholder="isActive ? 'Enter a new password to change it' : 'Set a password (min 6 characters)'"
                    autocomplete="new-password"
                    :aria-invalid="Boolean(error) || undefined"
                    :disabled="!savedShopEmail"
                />
                <p v-if="error" class="mt-1.5 text-[13px] font-medium text-danger">{{ error }}</p>
            </div>
            <Button variant="outline" :loading="busy === 'save'" loading-text="Saving" :disabled="!pw || !savedShopEmail || busy !== null" @click="save(pw)">
                {{ isActive ? 'Change password' : 'Enable access' }}
            </Button>
            <Button v-if="isActive" variant="ghost" class="text-danger hover:text-danger" :loading="busy === 'clear'" loading-text="Removing" :disabled="busy !== null" @click="clear">Remove access</Button>
        </div>
    </div>
</template>
