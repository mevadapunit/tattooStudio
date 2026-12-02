<script setup>
import { computed, ref, watch } from 'vue';
import { Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { formatPhone } from '@/lib/artists/options';
import { availabilityError, useAvailability } from '@/lib/artists/sales';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrength from '@/components/ui/PasswordStrength.vue';
import Sheet from '@/components/ui/Sheet.vue';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import AvailabilityIcon from './AvailabilityIcon.vue';

/** Create / edit sales user slide-over (tattoome-next SalesSheet). Pass `sales` to edit. */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ sales: { type: Object, default: null } });
const emit = defineEmits(['saved']);
const editing = computed(() => Boolean(props.sales));

const form = useForm({ name: '', username: '', email: '', phone: '', password: '' });
const photo = ref(null);
const progress = ref(null);
const existing = ref(null);
const removing = ref(false);
const initial = ref('');
watch([open, () => props.sales], ([v]) => {
    if (!v) return;
    const s = props.sales;
    form.reset({ name: s?.name ?? '', username: s?.username ?? '', email: s?.email ?? '', phone: formatPhone(s?.phone), password: '' });
    initial.value = JSON.stringify(form.values);
    photo.value = null;
    existing.value = s?.avatarUrl ?? null;
}, { immediate: true });
const dirty = computed(() => JSON.stringify(form.values) !== initial.value || Boolean(photo.value));

const emailCheck = useAvailability('email', () => form.values.email, { for: 'sales', enabled: () => !editing.value });
const usernameCheck = useAvailability('username', () => form.values.username, { for: 'sales', enabled: () => !editing.value });
const blocked = computed(() => emailCheck.result?.available === false || usernameCheck.result?.available === false);

/** Same rules and messages as tattoome-next salesCreateSchema / salesUpdateSchema. */
function validate(v) {
    const e = {};
    const name = v.name.trim();
    if (name.length < 2) e.name = 'Enter a full name';
    else if (name.length > 80) e.name = 'At most 80 characters';
    if (!editing.value) {
        const u = v.username.trim();
        if (u.length < 3) e.username = 'At least 3 characters';
        else if (u.length > 30) e.username = 'At most 30 characters';
        else if (!/^[a-zA-Z0-9_.]+$/.test(u)) e.username = 'Letters, numbers, dots and underscores only';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.email.trim())) e.email = 'Enter a valid email address';
    }
    const digits = v.phone.replace(/\D/g, '');
    if (!digits) e.phone = 'Enter a phone number';
    else if (digits.length !== 10) e.phone = "This isn't a valid phone number for United States. Check the area code and digits.";
    if (v.password) {
        if (v.password.length < 8) e.password = 'At least 8 characters';
        else if (v.password.length > 72) e.password = 'At most 72 characters';
        else if (!/[a-z]/.test(v.password)) e.password = 'Add a lowercase letter';
        else if (!/[A-Z]/.test(v.password)) e.password = 'Add an uppercase letter';
        else if (!/\d/.test(v.password)) e.password = 'Add a number';
    }
    return e;
}

async function uploadPhoto(id) {
    const fd = new FormData();
    fd.append('file', photo.value);
    await api.upload(`/sales/${id}/avatar`, fd, (p) => (progress.value = p));
}

const save = form.submit(async (v) => {
    const e = validate(v);
    if (Object.keys(e).length) return Object.assign(form.errors, e);
    try {
        if (editing.value) {
            const res = await api.put(`/sales/${props.sales.id}`, { name: v.name, phone: v.phone, password: v.password || null });
            if (photo.value) await uploadPhoto(props.sales.id);
            toast.success(res.message);
            open.value = false;
            emit('saved', props.sales.id);
        } else {
            const res = await api.post('/sales', { ...v, password: v.password || null });
            if (photo.value) {
                try {
                    await uploadPhoto(res.id);
                } catch (err) {
                    toast.error(err.message);
                }
            }
            toast.success(res.message);
            open.value = false;
            emit('saved', res.id);
        }
    } finally {
        progress.value = null;
    }
});

async function removePhoto() {
    if (!(await confirmAction({ title: `Remove ${props.sales.name}'s photo?`, description: 'The profile photo is deleted right away. You can upload a new one any time.', confirmLabel: 'Remove photo', tone: 'danger' }))) return;
    removing.value = true;
    try {
        await api.delete(`/sales/${props.sales.id}/avatar`);
        existing.value = null;
        toast.success('Photo removed.');
        emit('saved', props.sales.id);
    } catch (e) {
        toast.error(e.message);
    } finally {
        removing.value = false;
    }
}
</script>

<template>
    <Sheet v-model:open="open" :title="editing ? 'Edit sales user' : 'Add sales user'" :description="editing ? sales.email : 'Sales users onboard artists and see only their own artists.'">
        <form v-if="open" method="post" class="space-y-4" novalidate @submit.prevent="save">
            <Field label="Profile photo">
                <template v-if="existing && !photo && editing" #action>
                    <Button type="button" variant="ghost" size="xs" class="text-danger" :loading="removing" @click="removePhoto"><Trash2 /> Remove</Button>
                </template>
                <FileDrop v-model="photo" accept="image/*" :max-mb="10" :current="existing" :progress="progress" hint="JPG, PNG or WebP · up to 10 MB" @error="(m) => toast.error(m)" />
            </Field>

            <template v-if="!editing">
                <Field v-slot="{ id, invalid }" label="Full name" required :error="form.errors.name">
                    <Input :id="id" v-model="form.values.name" :invalid="invalid" maxlength="80" autocomplete="off" />
                </Field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="{ id, invalid }" label="Username" required :error="form.errors.username ?? availabilityError(usernameCheck)">
                        <Input :id="id" v-model="form.values.username" :invalid="invalid" maxlength="30" autocomplete="off" autocapitalize="none">
                            <template v-if="usernameCheck.pending || usernameCheck.result" #trailing><AvailabilityIcon :state="usernameCheck" /></template>
                        </Input>
                    </Field>
                    <Field v-slot="{ id, invalid }" label="Phone" required :error="form.errors.phone">
                        <PhoneInput :id="id" v-model="form.values.phone" :invalid="invalid" />
                    </Field>
                </div>
                <Field v-slot="{ id, invalid }" label="Email" required :error="form.errors.email ?? availabilityError(emailCheck)">
                    <Input :id="id" v-model="form.values.email" type="email" :invalid="invalid" autocomplete="off">
                        <template v-if="emailCheck.pending || emailCheck.result" #trailing><AvailabilityIcon :state="emailCheck" /></template>
                    </Input>
                </Field>
                <Field v-slot="{ id, invalid }" label="Password" hint="Optional. Leave blank and we'll email them a link to choose their own password." :error="form.errors.password">
                    <PasswordInput :id="id" v-model="form.values.password" :invalid="invalid" autocomplete="new-password" />
                    <PasswordStrength v-if="form.values.password" :value="form.values.password" />
                </Field>
            </template>

            <template v-else>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="{ id }" label="Username" hint="Can't be changed"><Input :id="id" :model-value="sales.username" readonly disabled /></Field>
                    <Field v-slot="{ id }" label="Email" hint="Can't be changed"><Input :id="id" :model-value="sales.email" readonly disabled /></Field>
                </div>
                <Field v-slot="{ id, invalid }" label="Full name" required :error="form.errors.name">
                    <Input :id="id" v-model="form.values.name" :invalid="invalid" maxlength="80" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Phone" required :error="form.errors.phone">
                    <PhoneInput :id="id" v-model="form.values.phone" :invalid="invalid" />
                </Field>
                <Field v-slot="{ id, invalid }" label="New password" hint="Optional. Setting one signs them out on all devices." :error="form.errors.password">
                    <PasswordInput :id="id" v-model="form.values.password" :invalid="invalid" autocomplete="new-password" placeholder="Leave blank to keep the current password" />
                    <PasswordStrength v-if="form.values.password" :value="form.values.password" />
                </Field>
            </template>

            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
                <Button
                    type="submit"
                    :loading="form.busy"
                    :loading-text="progress != null ? `Uploading ${progress}%` : editing ? 'Saving' : 'Creating'"
                    :disabled="editing ? !dirty : blocked"
                >
                    {{ editing ? 'Save changes' : 'Create sales user' }}
                </Button>
            </div>
        </form>
    </Sheet>
</template>
