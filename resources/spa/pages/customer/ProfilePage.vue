<script setup>
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Camera, Lock, Trash2 } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { fmtDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { useRequest } from '@/composables/useRequest';
import { formatPhone, STATE_OPTIONS } from '@/lib/customer/constants';
import PageHeader from '@/components/data/PageHeader.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardFooter from '@/components/ui/CardFooter.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/** My profile: photo, name, state, ZIP, mobile, sex; username, email, DOB and lead source are read-only. */
const blank = { firstName: '', lastName: '', state: '', zipcode: '', phone: '', sex: '' };
const form = useForm(blank);
const saved = ref({ ...blank });
const r = useRequest(async () => {
    const p = await api.get('/customer/profile');
    fill(p);
    return p;
});
const p = computed(() => r.data.value);
const stateOptions = STATE_OPTIONS.map(([code, name]) => ({ value: code, label: name, hint: code }));

function fill(profile) {
    // New accounts store the code ("CA"), legacy rows the full name ("California"): normalise to the code.
    const state = STATE_OPTIONS.find(([c, n]) => c === profile.state || n.toLowerCase() === String(profile.state ?? '').toLowerCase())?.[0] ?? profile.state ?? '';
    const next = { firstName: profile.firstName, lastName: profile.lastName, state, zipcode: profile.zipcode ?? '', phone: formatPhone(profile.phone ?? ''), sex: profile.sex ?? '' };
    saved.value = next;
    form.reset({ ...next });
}
const discard = () => form.reset({ ...saved.value });
const dirty = computed(() => Object.keys(blank).some((k) => String(form.values[k] ?? '') !== String(saved.value[k] ?? '')));
const RULES = {
    firstName: (v) => (!v.trim() ? 'First name is required' : null),
    lastName: (v) => (!v.trim() ? 'Last name is required' : null),
    phone: (v) => (!v.replace(/\D/g, '') ? 'Enter the mobile number' : v.replace(/\D/g, '').length !== 10 ? 'Enter a valid 10-digit mobile number' : null),
    state: (v) => (!v ? 'Select your state' : null),
    zipcode: (v) => (!/^\d{5}$/.test(v.trim()) ? 'Enter a 5-digit ZIP code' : null),
    sex: (v) => (!v ? 'Select an option' : null),
};
const submit = form.submit(async (v) => {
    for (const [k, rule] of Object.entries(RULES)) {
        const m = rule(String(v[k] ?? ''));
        if (m) form.errors[k] = m;
    }
    if (Object.keys(form.errors).length) return;
    try {
        const res = await api.put('/customer/profile', { ...v, phone: v.phone.replace(/\D/g, '') });
        r.data.value = res.profile;
        fill(res.profile);
        if (auth.user) auth.user.name = res.profile.name;
        toast.success(res.message);
    } catch (e) {
        form.applyError(e);
    }
});

// Photo
const input = ref(null);
const progress = ref(null);
const preview = ref(null);
const setAvatar = (url) => {
    r.data.value = { ...r.data.value, avatarUrl: url };
    if (auth.user) auth.user.avatarUrl = url;
};
async function upload(e) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) return toast.error('Photos must be under 5 MB.');
    if (!file.type.startsWith('image/')) return toast.error('Choose a JPG, PNG or WebP image.');
    const url = p.value?.avatarUrl;
    const ok = await confirmAction({ title: url ? 'Replace your profile photo?' : 'Use this as your profile photo?', description: `“${file.name}” is uploaded and artists see it on your profile.`, confirmLabel: url ? 'Replace photo' : 'Upload photo', tone: 'primary' });
    if (!ok) return;
    const local = URL.createObjectURL(file);
    preview.value = local;
    progress.value = 0;
    try {
        const res = await api.upload('/customer/profile/avatar', { avatar: file }, (n) => (progress.value = n));
        setAvatar(res.avatarUrl);
        toast.success(res.message);
    } catch (err) {
        toast.error(isApiError(err) ? err.message : 'Upload failed. Please try again.');
    } finally {
        progress.value = null;
        preview.value = null;
        URL.revokeObjectURL(local);
    }
}
async function removePhoto() {
    if (!(await confirmAction({ title: 'Remove profile photo?', description: 'Artists will see your initials instead.', confirmLabel: 'Remove photo', tone: 'danger' }))) return;
    try {
        const res = await api.delete('/customer/profile/avatar');
        setAvatar(null);
        toast.success(res.message);
    } catch (err) {
        toast.error(isApiError(err) ? err.message : 'Something went wrong. Please try again.');
    }
}
</script>

<template>
    <div v-if="r.loading.value && !p" class="mx-auto max-w-4xl space-y-6" aria-busy="true">
        <div class="space-y-2">
            <Skeleton class="h-8 w-48" />
            <Skeleton class="h-4 w-72" />
        </div>
        <div class="grid gap-6 lg:grid-cols-[300px_1fr]">
            <div class="space-y-6">
                <Skeleton class="h-64 rounded-xl" />
                <Skeleton class="h-56 rounded-xl" />
            </div>
            <Skeleton class="h-96 rounded-xl" />
        </div>
    </div>
    <div v-else class="mx-auto max-w-4xl">
        <PageHeader title="My profile" description="Keep your details up to date so artists can reach you." />
        <div class="grid gap-6 lg:grid-cols-[300px_1fr]">
            <div class="space-y-6">
                <Card>
                    <CardBody class="flex flex-col items-center text-center">
                        <button type="button" class="group relative rounded-full outline-none focus-visible:ring-4 focus-visible:ring-primary/25" aria-label="Change profile photo" :disabled="progress != null" @click="input?.click()">
                            <UserAvatar :name="p?.name ?? auth.user?.name ?? ''" :src="preview ?? p?.avatarUrl" class="size-28 text-2xl ring-4 ring-card" />
                            <span class="absolute inset-0 grid place-items-center rounded-full bg-black/45 text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"><Camera class="size-6" /></span>
                            <svg v-if="progress != null" class="absolute -inset-1.5 size-[calc(100%+12px)] -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
                                <circle cx="50" cy="50" r="47" fill="none" stroke-width="4" class="stroke-muted" />
                                <circle cx="50" cy="50" r="47" fill="none" stroke-width="4" stroke-linecap="round" class="stroke-primary transition-[stroke-dashoffset]" :stroke-dasharray="295" :stroke-dashoffset="295 - (295 * progress) / 100" />
                            </svg>
                        </button>
                        <p class="mt-3 font-semibold">{{ p?.name }}</p>
                        <p class="text-xs text-muted-foreground">JPG, PNG or WebP · up to 5 MB</p>
                        <div class="mt-4 flex gap-2">
                            <Button size="sm" variant="outline" :loading="progress != null" :loading-text="progress != null ? `${progress}%` : undefined" @click="input?.click()"><Camera /> {{ p?.avatarUrl ? 'Change photo' : 'Upload photo' }}</Button>
                            <Button v-if="p?.avatarUrl" size="sm" variant="ghost" aria-label="Remove photo" @click="removePhoto"><Trash2 /></Button>
                        </div>
                        <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="upload" />
                    </CardBody>
                </Card>
                <Card>
                    <div class="border-b px-5 py-4">
                        <h2 class="inline-flex items-center gap-2 text-[15px] font-semibold"><Lock class="size-3.5 text-muted-foreground" /> Account</h2>
                        <p class="text-[13px] text-muted-foreground">Contact support to change these.</p>
                    </div>
                    <CardBody>
                        <DescriptionList
                            :columns="1"
                            :items="[
                                { label: 'Username', value: p?.username ? `@${p.username}` : null },
                                { label: 'Email', value: p?.email },
                                { label: 'Date of birth', value: p?.dob ? fmtDate(p.dob) : null },
                                { label: 'How you found us', value: p?.leadSource },
                                { label: 'Member since', value: p ? fmtDate(p.memberSince) : null },
                            ]"
                        />
                        <RouterLink to="/account/settings" class="mt-4 inline-block text-[13px] font-medium text-primary hover:underline">Change password →</RouterLink>
                    </CardBody>
                </Card>
            </div>
            <Card class="h-fit">
                <CardHeader title="Personal details" />
                <form method="post" novalidate @submit.prevent="submit">
                    <CardBody class="grid gap-4 sm:grid-cols-2">
                        <Field label="First name" required :error="form.errors.firstName">
                            <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.firstName" :invalid="invalid" autocomplete="given-name" maxlength="50" /></template>
                        </Field>
                        <Field label="Last name" required :error="form.errors.lastName">
                            <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.lastName" :invalid="invalid" autocomplete="family-name" maxlength="50" /></template>
                        </Field>
                        <Field label="Mobile number" required :error="form.errors.phone">
                            <template #default="{ id, invalid }">
                                <Input :id="id" :model-value="form.values.phone" :invalid="invalid" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="(555) 123-4567" @update:model-value="(v) => (form.values.phone = formatPhone(v))" />
                            </template>
                        </Field>
                        <Field label="State" required :error="form.errors.state">
                            <template #default="{ id, invalid }"><Select :id="id" v-model="form.values.state" :invalid="invalid" :options="stateOptions" placeholder="Select state" /></template>
                        </Field>
                        <Field label="ZIP code" required :error="form.errors.zipcode">
                            <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.zipcode" :invalid="invalid" inputmode="numeric" maxlength="5" autocomplete="postal-code" /></template>
                        </Field>
                        <Field label="Sex" required :error="form.errors.sex">
                            <template #default="{ id, invalid }">
                                <div :id="id" role="radiogroup" :aria-invalid="invalid || undefined" class="grid grid-cols-3 gap-1 rounded-lg bg-muted p-1">
                                    <button
                                        v-for="v in ['MALE', 'FEMALE', 'OTHER']"
                                        :key="v"
                                        type="button"
                                        role="radio"
                                        :aria-checked="form.values.sex === v"
                                        :class="cn('h-8 rounded-md text-[13px] font-medium capitalize transition-all', form.values.sex === v ? 'bg-card text-foreground shadow-[var(--shadow-card)]' : 'text-muted-foreground hover:text-foreground')"
                                        @click="form.values.sex = v"
                                    >
                                        {{ v.toLowerCase() }}
                                    </button>
                                </div>
                            </template>
                        </Field>
                    </CardBody>
                    <CardFooter>
                        <Button variant="ghost" :disabled="!dirty || form.busy" @click="discard">Discard</Button>
                        <Button type="submit" :loading="form.busy" loading-text="Saving" :disabled="!dirty">Save changes</Button>
                    </CardFooter>
                </form>
            </Card>
        </div>
    </div>
</template>
