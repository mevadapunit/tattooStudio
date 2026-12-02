<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { Globe, Lock, Receipt } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Switch from '@/components/ui/Switch.vue';
import Textarea from '@/components/ui/Textarea.vue';
import { isArtist, isManager, loadOptions, options, toOptions } from '@/lib/showcase/options';
import BrandIcon from './BrandIcon.vue';
import SearchSelect from './SearchSelect.vue';

/**
 * Upload (create) or edit an artwork, like the Blade create / edit forms. `artwork` = edit;
 * `paymentId` prefills customer / placement / subject from a payment (Blade ?payment_id=).
 */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ artwork: { type: Object, default: null }, paymentId: { type: [String, Number], default: null } });
const emit = defineEmits(['saved']);

const editing = computed(() => !!props.artwork);
const blank = {
    artistId: '',
    customerId: '',
    styleId: '',
    subjectId: '',
    placementId: '',
    country: 'United States of America',
    zipcode: '',
    isPrivate: '0',
    postToInstagram: false,
    postToFacebook: false,
    instagramCaption: '',
    instagramHashtags: '',
    instagramMentions: '',
    facebookCaption: '',
    facebookHashtags: '',
    facebookMentions: '',
};
const form = useForm(blank);
const file = ref(null);
const progress = ref(null);
const payment = ref(null);
const metaWarning = ref(null);
const customers = reactive({ list: [], loading: false, label: null });

const artistOptions = computed(() => options.artists.map((a) => ({ value: String(a.id), label: a.name, hint: `@${a.username}`, avatarUrl: a.avatarUrl })));
const customerOptions = computed(() => customers.list.map((c) => ({ value: String(c.id), label: c.name, hint: c.email, avatarUrl: c.avatarUrl })));
const effectiveArtist = computed(() => (editing.value ? props.artwork.artistId : isManager.value ? form.values.artistId : 'me'));

watch(open, async (v) => {
    if (!v) return;
    loadOptions();
    file.value = null;
    progress.value = null;
    payment.value = null;
    metaWarning.value = null;
    customers.label = null;
    const a = props.artwork;
    form.reset(
        a
            ? {
                  ...blank,
                  artistId: String(a.artistId),
                  customerId: a.customer ? String(a.customer.id) : '',
                  styleId: a.style ? String(a.style.id) : '',
                  subjectId: a.subject ? String(a.subject.id) : '',
                  placementId: a.placement ? String(a.placement.id) : '',
                  country: a.country ?? '',
                  zipcode: a.zipcode ?? '',
                  isPrivate: a.isPrivate ? '1' : '0',
              }
            : blank,
    );
    if (a?.customer) customers.label = a.customer.name;
    if (!a && (!isManager.value || props.paymentId)) await applyDefaults();
});

/** Blade prefill: artist zipcode + specialty style, and the payment's customer / placement / subject. */
async function applyDefaults(artistId) {
    try {
        const d = await api.get('/showcase/artworks/defaults', { artistId: artistId || undefined, paymentId: props.paymentId || undefined });
        const v = form.values;
        if (d.artistId && !v.artistId) v.artistId = String(d.artistId);
        if (d.zipcode) v.zipcode = d.zipcode;
        if (d.styleId && !v.styleId) v.styleId = String(d.styleId);
        if (d.placementId) v.placementId = String(d.placementId);
        if (d.subjectId) v.subjectId = String(d.subjectId);
        if (d.customer) {
            v.customerId = String(d.customer.id);
            customers.label = d.customer.name;
        }
        payment.value = d.payment ? { ...d.payment, customer: d.customer?.name } : null;
    } catch {
        /* prefill is a convenience */
    }
}

function pickArtist(o) {
    form.values.customerId = '';
    customers.label = null;
    form.values.postToInstagram = false;
    form.values.postToFacebook = false;
    metaWarning.value = null;
    if (o) applyDefaults(o.value);
}

let seq = 0;
async function searchCustomers(q) {
    const mine = ++seq;
    customers.loading = true;
    try {
        const r = await api.get('/showcase/customers', { q: q || undefined });
        if (mine === seq) customers.list = r.data;
    } finally {
        if (mine === seq) customers.loading = false;
    }
}

/** Same check as the Blade form: the artist must have Meta credentials for that platform. */
async function toggleSocial(platform, on) {
    const field = platform === 'instagram' ? 'postToInstagram' : 'postToFacebook';
    if (!on) return (form.values[field] = false);
    if (isManager.value && !form.values.artistId) {
        metaWarning.value = 'Please select an artist first.';
        return;
    }
    form.values[field] = true;
    try {
        const r = await api.get('/showcase/artworks/meta-check', { artistId: isManager.value ? form.values.artistId : undefined });
        const ok = platform === 'instagram' ? r.hasInstagram : r.hasFacebook;
        const name = platform === 'instagram' ? 'Instagram' : 'Facebook';
        if (!ok) {
            form.values[field] = false;
            metaWarning.value = isArtist.value
                ? `You need to set up your ${name} credentials in Meta/Social Media before posting.`
                : `This artist has not set up ${name} credentials. Please ask the artist to update their Meta credentials.`;
        } else metaWarning.value = null;
    } catch (e) {
        form.values[field] = false;
        metaWarning.value = e.message;
    }
}

const save = form.submit(async (v) => {
    if (!editing.value && !file.value) {
        form.errors.image = 'Choose the artwork image.';
        return;
    }
    const body = {
        customerId: v.customerId || '',
        styleId: v.styleId,
        subjectId: v.subjectId,
        placementId: v.placementId,
        country: v.country,
        zipcode: v.zipcode,
        isPrivate: v.isPrivate,
        image: file.value ?? undefined,
    };
    if (!editing.value) {
        if (isManager.value) body.artistId = v.artistId;
        Object.assign(body, {
            postToInstagram: v.postToInstagram,
            postToFacebook: v.postToFacebook,
            ...(v.postToInstagram ? { instagramCaption: v.instagramCaption, instagramHashtags: v.instagramHashtags, instagramMentions: v.instagramMentions } : {}),
            ...(v.postToFacebook ? { facebookCaption: v.facebookCaption, facebookHashtags: v.facebookHashtags, facebookMentions: v.facebookMentions } : {}),
        });
    }
    progress.value = file.value ? 0 : null;
    try {
        const r = await api.upload(editing.value ? `/showcase/artworks/${props.artwork.id}` : '/showcase/artworks', body, file.value ? (p) => (progress.value = p) : undefined);
        toast.success(r.message);
        for (const f of r.socialFailed ?? []) toast.error(f);
        emit('saved', r.artwork);
        open.value = false;
    } finally {
        progress.value = null;
    }
});

const selectOpts = (rows) => toOptions(rows);
const social = [
    { key: 'instagram', field: 'postToInstagram', label: 'Instagram', cap: 'instagramCaption', tags: 'instagramHashtags', ment: 'instagramMentions', capMax: 2200, tagHint: 'art, tattoo, design (comma separated)', mentHint: 'Instagram usernames: @user1, @user2' },
    { key: 'facebook', field: 'postToFacebook', label: 'Facebook page', cap: 'facebookCaption', tags: 'facebookHashtags', ment: 'facebookMentions', capMax: 5000, tagHint: 'art, tattoo, design (comma separated)', mentHint: 'Facebook Page IDs to tag (not usernames), comma separated' },
];
const busy = computed(() => form.busy);
</script>

<template>
    <Sheet v-model:open="open" wide :title="editing ? `Edit ${artwork.title}` : 'Upload artwork'" :description="editing ? 'The title is generated automatically and can\'t be changed.' : 'Add a finished piece to the gallery.'">
        <form id="artwork-form" novalidate class="space-y-6" @submit.prevent="save">
            <Alert v-if="payment" tone="info" title="Prefilled from a payment">
                <span class="inline-flex flex-wrap items-center gap-1.5"><Receipt class="size-3.5" /> {{ payment.design || 'Tattoo' }} · {{ fmtDate(payment.date) }}<template v-if="payment.customer"> · {{ payment.customer }}</template></span>
            </Alert>

            <Field v-if="isManager && !editing" label="Artist" required :error="form.errors.artistId">
                <template #default="{ id, invalid }">
                    <SearchSelect :id="id" v-model="form.values.artistId" :invalid="invalid" avatars :options="artistOptions" :loading="options.loading" placeholder="Choose an artist" search-placeholder="Search artists" @change="pickArtist" />
                </template>
            </Field>
            <Field v-else-if="isManager && editing" label="Artist" hint="The artist can't be changed.">
                <p class="text-sm font-medium">{{ artwork.artist?.name }} <span class="text-muted-foreground">@{{ artwork.artist?.username }}</span></p>
            </Field>

            <Field :label="editing ? 'Replace image' : 'Artwork image'" :required="!editing" :error="form.errors.image">
                <template #default="{ invalid }">
                    <FileDrop
                        v-model="file"
                        :invalid="invalid"
                        :accept="editing ? 'image/jpeg,image/png,image/gif' : 'image/jpeg,image/png'"
                        :max-mb="20"
                        :current="artwork?.imageUrl"
                        :progress="progress"
                        :hint="editing ? 'JPG, PNG or GIF. Leave empty to keep the current image.' : 'JPG or PNG'"
                        @error="(m) => (form.errors.image = m)"
                    />
                </template>
            </Field>

            <div class="grid gap-4 sm:grid-cols-3">
                <Field label="Style" required :error="form.errors.styleId">
                    <template #default="{ id, invalid }"><SearchSelect :id="id" v-model="form.values.styleId" :invalid="invalid" :options="selectOpts(options.styles)" :loading="options.loading" placeholder="Choose…" /></template>
                </Field>
                <Field label="Subject" required :error="form.errors.subjectId">
                    <template #default="{ id, invalid }"><SearchSelect :id="id" v-model="form.values.subjectId" :invalid="invalid" :options="selectOpts(options.subjects)" :loading="options.loading" placeholder="Choose…" /></template>
                </Field>
                <Field label="Placement" required :error="form.errors.placementId">
                    <template #default="{ id, invalid }"><SearchSelect :id="id" v-model="form.values.placementId" :invalid="invalid" :options="selectOpts(options.placements)" :loading="options.loading" placeholder="Choose…" /></template>
                </Field>
            </div>

            <Field label="Customer" hint="Optional. The artwork also appears in this customer's gallery." :error="form.errors.customerId">
                <template #default="{ id, invalid }">
                    <SearchSelect
                        :id="id"
                        v-model="form.values.customerId"
                        :invalid="invalid"
                        remote
                        clearable
                        avatars
                        :disabled="!effectiveArtist"
                        :options="customerOptions"
                        :loading="customers.loading"
                        :current-label="customers.label"
                        :placeholder="effectiveArtist ? 'No customer' : 'Choose an artist first'"
                        search-placeholder="Search customers by name or email"
                        @search="searchCustomers"
                        @change="(o) => (customers.label = o?.label ?? null)"
                    />
                </template>
            </Field>

            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Country" required :error="form.errors.country">
                    <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.country" :invalid="invalid" maxlength="100" autocomplete="country-name" /></template>
                </Field>
                <Field label="ZIP code" required :error="form.errors.zipcode">
                    <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.zipcode" :invalid="invalid" inputmode="numeric" maxlength="10" autocomplete="postal-code" class="tabular" /></template>
                </Field>
            </div>

            <Field label="Who can see it" required :error="form.errors.isPrivate">
                <div class="grid gap-2 sm:grid-cols-2" role="radiogroup" aria-label="Who can see it">
                    <button
                        v-for="o in [
                            { v: '0', icon: Globe, title: 'Artist page & customer page', body: 'Public on the artist profile and in the customer\'s gallery.' },
                            { v: '1', icon: Lock, title: 'Customer page only', body: 'Only the linked customer sees it.' },
                        ]"
                        :key="o.v"
                        type="button"
                        role="radio"
                        :aria-checked="form.values.isPrivate === o.v"
                        :class="['flex items-start gap-3 rounded-xl border bg-card p-3 text-left transition-all hover:border-foreground/25', form.values.isPrivate === o.v && 'border-primary bg-primary-soft/50 ring-[3px] ring-primary/15']"
                        @click="form.values.isPrivate = o.v"
                    >
                        <component :is="o.icon" :class="['mt-0.5 size-4 shrink-0', form.values.isPrivate === o.v ? 'text-primary' : 'text-muted-foreground']" />
                        <span>
                            <span class="block text-[13px] font-medium">{{ o.title }}</span>
                            <span class="block text-xs text-muted-foreground">{{ o.body }}</span>
                        </span>
                    </button>
                </div>
            </Field>

            <section v-if="!editing" class="space-y-3 rounded-xl border bg-muted/20 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-[15px] font-semibold">Post to social media</h3>
                        <p class="text-[13px] text-muted-foreground">Published on Meta right after the upload.</p>
                    </div>
                    <RouterLink v-if="isArtist" to="/studio/social" class="text-[13px] font-medium text-primary hover:underline">Meta settings</RouterLink>
                </div>
                <Alert v-if="metaWarning" tone="warning">
                    {{ metaWarning }}
                    <RouterLink v-if="isArtist" to="/studio/social" class="mt-1 block font-semibold text-primary hover:underline">Go to Meta settings</RouterLink>
                </Alert>
                <div v-for="s in social" :key="s.key" class="card">
                    <label class="flex cursor-pointer items-center justify-between gap-3 p-3">
                        <span class="flex items-center gap-2 text-sm font-medium"><BrandIcon :name="s.key" class="text-muted-foreground" /> Post to {{ s.label }}</span>
                        <Switch :model-value="form.values[s.field]" @update:model-value="(v) => toggleSocial(s.key, v)" />
                    </label>
                    <div v-if="form.values[s.field]" class="animate-fade-in space-y-3 border-t p-3">
                        <Field label="Caption" hint="Optional. Leave blank for an automatic caption with style, placement and subject." :error="form.errors[s.cap]">
                            <template #default="{ id, invalid }"><Textarea :id="id" v-model="form.values[s.cap]" :invalid="invalid" :maxlength="s.capMax" rows="3" class="min-h-20" /></template>
                        </Field>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <Field label="Hashtags" :hint="s.tagHint" :error="form.errors[s.tags]">
                                <template #default="{ id, invalid }"><Input :id="id" v-model="form.values[s.tags]" :invalid="invalid" maxlength="1000" /></template>
                            </Field>
                            <Field label="Mentions" :hint="s.mentHint" :error="form.errors[s.ment]">
                                <template #default="{ id, invalid }"><Input :id="id" v-model="form.values[s.ment]" :invalid="invalid" maxlength="1000" /></template>
                            </Field>
                        </div>
                    </div>
                </div>
            </section>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="busy" @click="open = false">Cancel</Button>
            <Button type="submit" form="artwork-form" :loading="busy" :loading-text="progress != null && progress < 100 ? `Uploading ${progress}%` : 'Saving'">{{ editing ? 'Save changes' : 'Upload artwork' }}</Button>
        </template>
    </Sheet>
</template>
