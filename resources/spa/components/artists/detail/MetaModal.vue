<script setup>
import { ref, watch } from 'vue';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';

/** Admin edit of an artist's Meta credentials (tattoome-next MetaModal). Secrets are write-only. */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ artistId: { type: Number, required: true } });
const data = ref(null);
const form = useForm({ appId: '', appSecret: '', facebookPageId: '', facebookPageName: '', instagramAccountId: '', instagramUsername: '', accessToken: '' });

watch(open, async (v) => {
    if (!v) return;
    data.value = null;
    try {
        const d = await api.get(`/artists/${props.artistId}/meta`);
        form.reset({ appId: d.appId, appSecret: '', facebookPageId: d.facebookPageId, facebookPageName: d.facebookPageName, instagramAccountId: d.instagramAccountId, instagramUsername: d.instagramUsername, accessToken: '' });
        data.value = d;
    } catch (e) {
        toast.error(e.message);
        open.value = false;
    }
});

const REQUIRED = {
    appId: 'Enter the Facebook App ID',
    facebookPageId: 'Enter the Facebook Page ID',
    facebookPageName: 'Enter the Facebook Page name',
    instagramAccountId: 'Enter the Instagram Business Account ID',
    instagramUsername: 'Enter the Instagram username',
};
const save = form.submit(async (v) => {
    const e = {};
    for (const [k, msg] of Object.entries(REQUIRED)) if (!String(v[k]).trim()) e[k] = msg;
    if (Object.keys(e).length) return Object.assign(form.errors, e);
    const res = await api.put(`/artists/${props.artistId}/meta`, v);
    toast.success(res.message);
    open.value = false;
});
</script>

<template>
    <Modal v-model:open="open" title="Meta credentials" description="Facebook and Instagram details used for social posting. Secrets are stored encrypted and never shown." class="sm:max-w-lg">
        <div v-if="!data" class="space-y-3"><Skeleton v-for="i in 4" :key="i" class="h-10" /></div>
        <form v-else method="post" class="space-y-4 pb-4" novalidate @submit.prevent="save">
            <div class="grid gap-4 sm:grid-cols-2">
                <Field v-slot="{ id, invalid }" label="Facebook App ID" required :error="form.errors.appId">
                    <Input :id="id" v-model="form.values.appId" :invalid="invalid" maxlength="64" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Facebook App Secret" :required="!data.hasAppSecret" :error="form.errors.appSecret" :hint="data.hasAppSecret ? 'Saved. Leave blank to keep it.' : null">
                    <PasswordInput :id="id" v-model="form.values.appSecret" :invalid="invalid" maxlength="255" autocomplete="off" :placeholder="data.hasAppSecret ? '••••••••' : ''" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Facebook Page ID" required :error="form.errors.facebookPageId">
                    <Input :id="id" v-model="form.values.facebookPageId" :invalid="invalid" maxlength="64" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Facebook Page name" required :error="form.errors.facebookPageName">
                    <Input :id="id" v-model="form.values.facebookPageName" :invalid="invalid" maxlength="80" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Instagram Business Account ID" required :error="form.errors.instagramAccountId">
                    <Input :id="id" v-model="form.values.instagramAccountId" :invalid="invalid" maxlength="64" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Instagram username" required :error="form.errors.instagramUsername">
                    <Input :id="id" v-model="form.values.instagramUsername" :invalid="invalid" maxlength="30">
                        <template #leading><span class="text-xs">@</span></template>
                    </Input>
                </Field>
            </div>
            <Field v-slot="{ id, invalid }" label="Access token" :required="!data.hasAccessToken" :error="form.errors.accessToken" :hint="data.hasAccessToken ? 'Saved. Paste a new token to replace it.' : null">
                <Textarea :id="id" v-model="form.values.accessToken" :invalid="invalid" maxlength="5000" rows="3" class="min-h-20 font-mono text-xs" :placeholder="data.hasAccessToken ? '••••••••' : ''" />
            </Field>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
                <Button type="submit" :loading="form.busy" loading-text="Saving">Save credentials</Button>
            </div>
        </form>
    </Modal>
</template>
