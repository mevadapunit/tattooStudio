<script setup>
import { computed, ref, watch } from 'vue';
import { Loader2, Upload } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtAgo } from '@/lib/format';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';
import Segmented from '@/components/data/Segmented.vue';
import { isVideo, uploadSiteMedia } from './media-api';

/** The media library: everything uploaded before, plus the pictures already on the page being edited. */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ kind: { type: String, default: 'image' }, pageImages: { type: Array, default: () => [] } });
const emit = defineEmits(['pick']);
const tab = ref('uploads');
const q = ref('');
const page = ref(1);
const data = ref(null);
const pending = ref(false);
const busy = ref(false);
let seq = 0;
async function load() {
    const mine = ++seq;
    pending.value = true;
    try {
        const r = await api.get('/site/admin/media', { kind: props.kind, q: q.value || undefined, page: page.value, pageSize: 48, sort: '-createdAt' });
        if (mine === seq) data.value = r;
    } catch (e) {
        if (mine === seq) toast.error(e.message);
    } finally {
        if (mine === seq) pending.value = false;
    }
}
watch([open, q, page], () => open.value && load(), { immediate: true });
const pageList = computed(() => [...new Set(props.pageImages)].filter((u) => (props.kind === 'video' ? isVideo(u) : !isVideo(u))));
const uploads = computed(() => (data.value?.data ?? []).map((m) => ({ url: m.url, label: m.name ?? '', sub: fmtAgo(m.createdAt), w: m.width ?? undefined, h: m.height ?? undefined })));
const onPage = computed(() => pageList.value.map((u) => ({ url: u, label: decodeURIComponent(u.split('/').pop() ?? u) })));
async function onFiles(e) {
    const files = [...(e.target.files ?? [])];
    e.target.value = '';
    if (!files.length) return;
    busy.value = true;
    try {
        for (const f of files) await uploadSiteMedia(f);
        tab.value = 'uploads';
        page.value = 1;
        await load();
        toast.success(files.length > 1 ? `${files.length} files uploaded.` : 'Uploaded.');
    } catch {
        /* toast shown */
    } finally {
        busy.value = false;
    }
}
const accept = computed(() => (props.kind === 'video' ? 'video/mp4,video/webm,video/quicktime' : 'image/*'));
</script>

<template>
    <Modal v-model:open="open" :title="kind === 'video' ? 'Video library' : 'Image library'" class="sm:max-w-3xl">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <Segmented
                v-model="tab"
                :options="[
                    { value: 'uploads', label: 'Uploads', count: data?.meta?.total },
                    { value: 'page', label: 'On this page', count: pageList.length },
                ]"
            />
            <Input v-if="tab === 'uploads'" v-model="q" maxlength="100" placeholder="Search file name" class="h-8 max-w-56 text-sm sm:h-8" @update:model-value="page = 1" />
            <label :class="cn('ml-auto inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground', busy && 'pointer-events-none opacity-60')">
                <Loader2 v-if="busy" class="size-4 animate-spin" /><Upload v-else class="size-4" /> Upload
                <input type="file" hidden multiple :accept="accept" @change="onFiles" />
            </label>
        </div>
        <div class="max-h-[60vh] overflow-y-auto">
            <template v-if="tab === 'uploads'">
                <div v-if="pending && !data" class="grid h-40 place-items-center text-muted-foreground"><Loader2 class="size-5 animate-spin" /></div>
                <p v-else-if="!uploads.length" class="py-12 text-center text-sm text-muted-foreground">Nothing uploaded yet. Upload a file to start your library.</p>
                <ul v-else class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6">
                    <li v-for="m in uploads" :key="m.url">
                        <button type="button" class="group block w-full text-left" :title="m.label" @click="emit('pick', m.url, m.w, m.h)">
                            <span class="block aspect-square overflow-hidden rounded-md border bg-muted transition group-hover:ring-2 group-hover:ring-primary">
                                <video v-if="isVideo(m.url)" :src="m.url" muted class="size-full object-cover" />
                                <img v-else :src="m.url" alt="" loading="lazy" class="size-full object-cover" />
                            </span>
                            <span class="mt-1 block truncate text-[11px] text-muted-foreground">{{ m.sub ?? m.label }}</span>
                        </button>
                    </li>
                </ul>
            </template>
            <template v-else>
                <ul v-if="onPage.length" class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6">
                    <li v-for="m in onPage" :key="m.url">
                        <button type="button" class="group block w-full text-left" :title="m.label" @click="emit('pick', m.url)">
                            <span class="block aspect-square overflow-hidden rounded-md border bg-muted transition group-hover:ring-2 group-hover:ring-primary">
                                <video v-if="isVideo(m.url)" :src="m.url" muted class="size-full object-cover" />
                                <img v-else :src="m.url" alt="" loading="lazy" class="size-full object-cover" />
                            </span>
                            <span class="mt-1 block truncate text-[11px] text-muted-foreground">{{ m.label }}</span>
                        </button>
                    </li>
                </ul>
                <p v-else class="py-12 text-center text-sm text-muted-foreground">This page has no {{ kind === 'video' ? 'videos' : 'images' }} yet.</p>
            </template>
        </div>
        <div v-if="tab === 'uploads' && data?.meta?.lastPage > 1" class="mt-3 flex items-center justify-end gap-2 text-sm">
            <Button size="sm" variant="outline" :disabled="page <= 1" @click="page--">Previous</Button>
            <span class="text-muted-foreground">{{ page }} / {{ data.meta.lastPage }}</span>
            <Button size="sm" variant="outline" :disabled="page >= data.meta.lastPage" @click="page++">Next</Button>
        </div>
    </Modal>
</template>
