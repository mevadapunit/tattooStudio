<script setup>
import { computed, ref, useId, watch } from 'vue';
import { Link2, Upload } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { readDuration, toEmbedUrl } from '@/lib/content/tutorials';
import Segmented from '@/components/data/Segmented.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Textarea from '@/components/ui/Textarea.vue';
import TutorialVideo from './TutorialVideo.vue';

/** Create / edit a tutorial (admin). `tutorial` null → create. Same fields and rules as the Blade form. */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ tutorial: { type: Object, default: null }, categories: { type: Array, default: () => [] }, nextSort: { type: Number, default: 0 } });
const emit = defineEmits(['saved']);

const MAX_MB = 50;
const listId = useId();
const empty = { title: '', titleDescription: '', category: '', videoType: 'upload', link: '', videoDuration: '', sort: '0' };
const form = useForm(empty);
const file = ref(null);
const progress = ref(null);

watch(open, (v) => {
    if (!v) return;
    file.value = null;
    progress.value = null;
    const t = props.tutorial;
    form.reset(
        t
            ? {
                  title: t.title ?? '',
                  titleDescription: t.titleDescription ?? '',
                  category: t.category ?? '',
                  videoType: t.kind === 'video' ? 'upload' : 'link',
                  link: t.link ?? '',
                  videoDuration: t.videoDuration ?? '',
                  sort: String(t.sort ?? 0),
              }
            : { ...empty, sort: String(props.nextSort) },
    );
});

const embed = computed(() => (form.values.videoType === 'link' ? toEmbedUrl(form.values.link) : null));
const hasCurrentVideo = computed(() => props.tutorial?.kind === 'video' && props.tutorial.videoUrl);
const filePreview = ref(null);
watch(file, async (f, old) => {
    if (filePreview.value) URL.revokeObjectURL(filePreview.value);
    filePreview.value = f ? URL.createObjectURL(f) : null;
    if (f && f !== old) {
        const d = await readDuration(f);
        if (d) form.values.videoDuration = d;
    }
});

const save = form.submit(async (v) => {
    if (v.videoType === 'upload' && !file.value && !hasCurrentVideo.value) {
        form.errors.video = 'Choose a video to upload.';
        return;
    }
    const body = {
        title: v.title,
        title_description: v.titleDescription,
        category: v.category,
        video_type: v.videoType,
        link: v.videoType === 'link' ? v.link : '',
        video_duration: v.videoDuration,
        sort: v.sort === '' ? 0 : v.sort,
    };
    if (v.videoType === 'upload' && file.value) body.video = file.value;
    progress.value = file.value ? 0 : null;
    try {
        const url = props.tutorial ? `/content/admin/tutorials/${props.tutorial.id}` : '/content/admin/tutorials';
        const res = await api.upload(url, body, (p) => (progress.value = p));
        toast.success(res.message);
        emit('saved');
        open.value = false;
    } finally {
        progress.value = null;
    }
});
const busyLabel = computed(() => (progress.value !== null && progress.value < 100 ? `Uploading ${progress.value}%` : 'Saving'));
</script>

<template>
    <Sheet v-model:open="open" wide :title="tutorial ? 'Edit tutorial' : 'Add tutorial'" :description="tutorial ? tutorial.title : 'Upload a video (up to 50 MB) or link a YouTube / Vimeo video.'">
        <form class="space-y-5" novalidate @submit.prevent="save">
            <Field v-slot="p" label="Title" required :error="form.errors.title">
                <Input :id="p.id" v-model="form.values.title" :invalid="p.invalid" maxlength="255" placeholder="Enter title" />
            </Field>
            <Field v-slot="p" label="Title description" hint="Optional: a short description shown on the tutorial card (max 1000 characters)." :error="form.errors.titleDescription">
                <Textarea :id="p.id" v-model="form.values.titleDescription" :invalid="p.invalid" :maxlength="1000" class="min-h-20" placeholder="Enter a brief description for this tutorial…" />
            </Field>
            <div class="grid gap-4 sm:grid-cols-3">
                <Field v-slot="p" class="sm:col-span-2" label="Category" hint="Pick an existing one or type a new one." :error="form.errors.category">
                    <Input :id="p.id" v-model="form.values.category" :invalid="p.invalid" :list="listId" maxlength="255" autocomplete="off" placeholder="e.g. Getting Started, Marketing" />
                    <datalist :id="listId"><option v-for="c in categories" :key="c" :value="c" /></datalist>
                </Field>
                <Field v-slot="p" label="Sort order" :error="form.errors.sort">
                    <Input :id="p.id" v-model="form.values.sort" :invalid="p.invalid" type="number" inputmode="numeric" class="tabular" />
                </Field>
            </div>

            <div class="space-y-3">
                <p class="text-[13px] font-medium text-foreground/90">Video type<span class="ml-0.5 text-danger">*</span></p>
                <Segmented v-model="form.values.videoType" label="Video type" :options="[{ value: 'upload', label: 'Upload video' }, { value: 'link', label: 'Video link' }]" />

                <div v-if="form.values.videoType === 'link'" class="animate-fade-in space-y-3">
                    <Field v-slot="p" label="Video link" required :error="form.errors.link">
                        <Input :id="p.id" v-model="form.values.link" :invalid="p.invalid" inputmode="url" placeholder="https://youtu.be/…">
                            <template #leading><Link2 /></template>
                        </Input>
                    </Field>
                    <TutorialVideo v-if="embed" kind="embed" :link="embed" title="Preview" />
                    <div v-else class="grid aspect-video place-items-center rounded-xl border border-dashed bg-muted/30 text-[13px] text-muted-foreground">Paste a link to preview it here</div>
                </div>

                <div v-else class="animate-fade-in space-y-3">
                    <FileDrop
                        v-model="file"
                        accept="video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,video/webm,.mp4,.mov,.avi,.mkv,.webm"
                        :max-mb="MAX_MB"
                        :progress="progress"
                        :invalid="Boolean(form.errors.video)"
                        label="Drop a video here or click to browse"
                        :hint="`MP4, MOV, AVI, MKV or WebM · up to ${MAX_MB} MB`"
                        @error="(m) => (form.errors.video = m)"
                    />
                    <p v-if="form.errors.video" role="alert" class="text-[13px] font-medium text-danger">{{ form.errors.video }}</p>
                    <TutorialVideo v-if="filePreview" kind="video" :video-url="filePreview" title="Preview" />
                    <div v-else-if="hasCurrentVideo" class="space-y-1.5">
                        <p class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground"><Upload class="size-3.5" /> Current video (kept unless you choose a new file)</p>
                        <TutorialVideo kind="video" :video-url="tutorial.videoUrl" :title="tutorial.title" />
                    </div>
                </div>
            </div>

            <Field
                v-slot="p"
                label="Video duration"
                :hint="form.values.videoType === 'upload' ? 'Calculated from the uploaded video.' : 'Enter it for video links, e.g. 2:48.'"
                :error="form.errors.videoDuration"
            >
                <Input :id="p.id" v-model="form.values.videoDuration" :invalid="p.invalid" :readonly="form.values.videoType === 'upload'" maxlength="20" class="tabular sm:max-w-40" placeholder="2:48" />
            </Field>
            <button type="submit" class="hidden" />
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
            <Button :loading="form.busy" :loading-text="busyLabel" @click="save">{{ tutorial ? 'Save changes' : 'Add tutorial' }}</Button>
        </template>
    </Sheet>
</template>
