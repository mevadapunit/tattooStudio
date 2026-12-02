<script setup>
import { ref } from 'vue';
import { Film, ImagePlus, Images, Loader2, Upload, X } from 'lucide-vue-next';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import { media } from '@/lib/site/links';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import MediaLibrary from './MediaLibrary.vue';
import { isVideo, uploadSiteMedia } from './media-api';

/** Image (or video) setting: thumbnail, address, upload and library buttons. Emits `size` (w, h) for uploads / picks. */
const props = defineProps({ modelValue: { type: String, default: '' }, kind: { type: String, default: 'image' }, pageImages: { type: Array, default: () => [] }, compact: Boolean });
const emit = defineEmits(['update:modelValue', 'size']);
const busy = ref(null);
const open = ref(false);
const input = ref(null);
async function upload(f) {
    busy.value = 0;
    try {
        const m = await uploadSiteMedia(f, (p) => (busy.value = p));
        emit('update:modelValue', m.url);
        if (m.width && m.height) emit('size', m.width, m.height);
        toast.success('Uploaded.');
    } catch {
        /* toast shown */
    } finally {
        busy.value = null;
    }
}
function onFile(e) {
    const f = e.target.files?.[0];
    e.target.value = '';
    if (f) upload(f);
}
function pick(url, w, h) {
    emit('update:modelValue', url);
    if (w && h) emit('size', w, h);
    open.value = false;
}
</script>

<template>
    <div class="space-y-2">
        <div :class="cn('flex gap-3', compact ? 'items-center' : 'items-start')">
            <div :class="cn('relative grid shrink-0 place-items-center overflow-hidden rounded-lg border bg-[repeating-conic-gradient(#e5e7eb_0_25%,#fff_0_50%)] bg-[length:14px_14px]', compact ? 'size-12' : 'size-20')">
                <template v-if="modelValue">
                    <video v-if="kind === 'video' || isVideo(modelValue)" :src="media(modelValue)" muted class="size-full object-cover" />
                    <img v-else :src="media(modelValue)" alt="" class="size-full object-contain" />
                </template>
                <Film v-else-if="kind === 'video'" class="size-6 text-muted-foreground" />
                <ImagePlus v-else class="size-6 text-muted-foreground" />
                <span v-if="busy !== null" class="absolute inset-0 grid place-items-center bg-black/50 text-xs font-semibold text-white"><Loader2 class="size-4 animate-spin" /> {{ busy }}%</span>
            </div>
            <div class="min-w-0 flex-1 space-y-2">
                <Input
                    :model-value="modelValue ?? ''"
                    maxlength="2048"
                    :placeholder="kind === 'video' ? '/spa/site/wp-content/…/clip.mp4' : '/spa/site/wp-content/…/photo.jpg'"
                    class="h-8 text-xs sm:h-8"
                    @update:model-value="emit('update:modelValue', $event)"
                />
                <div class="flex flex-wrap gap-1.5">
                    <Button size="sm" variant="outline" class="h-7 px-2 text-xs" :disabled="busy !== null" @click="input?.click()"><Upload /> Upload</Button>
                    <Button size="sm" variant="outline" class="h-7 px-2 text-xs" @click="open = true"><Images /> Library</Button>
                    <Button v-if="modelValue" size="sm" variant="ghost" class="h-7 px-2 text-xs" @click="emit('update:modelValue', '')"><X /> Remove</Button>
                </div>
            </div>
        </div>
        <input ref="input" type="file" hidden :accept="kind === 'video' ? 'video/mp4,video/webm,video/quicktime' : 'image/*'" @change="onFile" />
        <MediaLibrary v-model:open="open" :kind="kind" :page-images="pageImages" @pick="pick" />
    </div>
</template>
