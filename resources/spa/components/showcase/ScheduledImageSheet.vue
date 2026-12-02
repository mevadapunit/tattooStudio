<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '@/lib/api';
import { isoDay } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import DateInput from '@/components/ui/DateInput.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Textarea from '@/components/ui/Textarea.vue';
import { isArtist, isManager, loadOptions, options } from '@/lib/showcase/options';
import SearchSelect from './SearchSelect.vue';

/** Add / edit a banner or carousel image (same fields and rules as the Blade forms). */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ kind: { type: String, required: true }, row: { type: Object, default: null } });
const emit = defineEmits(['saved']);

const banner = computed(() => props.kind === 'banner');
const one = computed(() => (banner.value ? 'banner' : 'carousel image'));
const path = computed(() => (banner.value ? '/showcase/banners' : '/showcase/carousel'));
// Blade rules: banners JPG/PNG ≤ 2 MB, at least 1200×600; carousel JPG/PNG/GIF (≤ 2 MB for artists).
const rules = computed(() =>
    banner.value
        ? { accept: 'image/jpeg,image/png', maxMb: 2, hint: 'JPG or PNG · at least 1200×600 px · up to 2 MB' }
        : { accept: 'image/jpeg,image/png,image/gif', maxMb: isArtist.value ? 2 : 20, hint: `JPG, PNG or GIF${isArtist.value ? ' · up to 2 MB' : ''}` },
);

const form = useForm({ artistId: '', fromDate: '', toDate: '', description: '' });
const file = ref(null);
const progress = ref(null);
const artistOptions = computed(() => options.artists.map((a) => ({ value: String(a.id), label: a.name, hint: `@${a.username}`, avatarUrl: a.avatarUrl })));

watch(open, (v) => {
    if (!v) return;
    loadOptions();
    file.value = null;
    progress.value = null;
    const r = props.row;
    form.reset(r ? { artistId: String(r.artistId), fromDate: r.fromDate ?? '', toDate: r.toDate ?? '', description: r.description ?? '' } : { artistId: '', fromDate: isoDay(new Date()), toDate: '', description: '' });
});

function imageSize(f) {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(f);
        const img = new Image();
        img.onload = () => (resolve({ w: img.naturalWidth, h: img.naturalHeight }), URL.revokeObjectURL(url));
        img.onerror = () => (resolve(null), URL.revokeObjectURL(url));
        img.src = url;
    });
}
// Reject undersized banners before uploading (the server checks too).
watch(file, async (f) => {
    delete form.errors.image;
    if (!f || !banner.value) return;
    const s = await imageSize(f);
    if (s && (s.w < 1200 || s.h < 600)) {
        file.value = null;
        form.errors.image = `The banner image must be at least 1200x600 pixels (this one is ${s.w}×${s.h}).`;
    }
});

const save = form.submit(async (v) => {
    if (!props.row && !file.value) {
        form.errors.image = `The ${one.value} field is required.`;
        return;
    }
    progress.value = file.value ? 0 : null;
    try {
        const body = { fromDate: v.fromDate, toDate: v.toDate, description: v.description, image: file.value ?? undefined };
        if (!props.row && isManager.value) body.artistId = v.artistId;
        const r = await api.upload(props.row ? `${path.value}/${props.row.id}` : path.value, body, file.value ? (p) => (progress.value = p) : undefined);
        toast.success(r.message);
        emit('saved');
        open.value = false;
    } finally {
        progress.value = null;
    }
});
</script>

<template>
    <Sheet v-model:open="open" :title="row ? `Edit ${one}` : `Add ${one}`" :description="row && isManager && row.artist ? `For ${row.artist.name}` : null">
        <form :id="`${kind}-form`" novalidate class="space-y-5" @submit.prevent="save">
            <Field v-if="isManager && !row" label="Artist" required :error="form.errors.artistId">
                <template #default="{ id, invalid }">
                    <SearchSelect :id="id" v-model="form.values.artistId" :invalid="invalid" avatars :options="artistOptions" :loading="options.loading" placeholder="Choose an artist" search-placeholder="Search artists" />
                </template>
            </Field>
            <Field label="Image" :required="!row" :error="form.errors.image" :hint="banner ? 'Recommended size 1200×600 px.' : null">
                <template #default="{ invalid }">
                    <FileDrop v-model="file" :invalid="invalid" :accept="rules.accept" :max-mb="rules.maxMb" :hint="rules.hint" :current="row?.imageUrl" :progress="progress" @error="(m) => (form.errors.image = m)" />
                </template>
            </Field>
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Start date" required :error="form.errors.fromDate">
                    <template #default="{ id, invalid }"><DateInput :id="id" v-model="form.values.fromDate" :invalid="invalid" /></template>
                </Field>
                <Field label="End date" required :error="form.errors.toDate">
                    <template #default="{ id, invalid }"><DateInput :id="id" v-model="form.values.toDate" :invalid="invalid" :min="form.values.fromDate || undefined" /></template>
                </Field>
            </div>
            <Field label="Description" :error="form.errors.description">
                <template #default="{ id, invalid }"><Textarea :id="id" v-model="form.values.description" :invalid="invalid" rows="3" :maxlength="5000" placeholder="Optional note, e.g. Halloween flash day" /></template>
            </Field>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
            <Button type="submit" :form="`${kind}-form`" :loading="form.busy" :loading-text="progress != null && progress < 100 ? `Uploading ${progress}%` : 'Saving'">{{ row ? 'Save changes' : `Add ${one}` }}</Button>
        </template>
    </Sheet>
</template>
