<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { AlertCircle, Camera, RotateCcw, Store, Trash2, X } from 'lucide-vue-next';
import { confirmAction } from '@/lib/confirm';
import { cn } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/**
 * Top of the artist form (tattoome-next artist-form/profile-header): the profile photo and name.
 * The photo is picked here (click or drop), previewed straight away and uploaded on save.
 * slot = { savedUrl, file, removed, progress }.
 */
const props = defineProps({
    name: { type: String, default: '' },
    shopName: { type: String, default: '' },
    self: Boolean,
    avatar: { type: Object, required: true },
    disabled: Boolean,
});
const emit = defineEmits(['pick', 'remove', 'undo']);

const AVATAR_RULES = { maxMb: 10, types: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'] };
const input = ref(null);
const errors = reactive({ avatar: null });
const drag = ref(false);
const checking = ref(false);
const whose = computed(() => (props.self ? 'your' : "the artist's"));

const preview = ref(null);
watch(
    () => props.avatar.file,
    (f) => {
        if (preview.value) URL.revokeObjectURL(preview.value);
        preview.value = f ? URL.createObjectURL(f) : null;
    },
    { immediate: true },
);
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value));
const src = computed(() => preview.value ?? (props.avatar.removed ? null : props.avatar.savedUrl));
const status = computed(() => (props.avatar.file ? 'new' : props.avatar.removed ? 'removed' : null));

const mb = (n) => `${(n / 1024 / 1024).toFixed(1)} MB`;
function measure(file) {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => (resolve({ w: img.naturalWidth, h: img.naturalHeight }), URL.revokeObjectURL(url));
        img.onerror = () => (resolve(null), URL.revokeObjectURL(url));
        img.src = url;
    });
}
async function take(list) {
    const file = list?.[0];
    if (!file || props.disabled) return;
    checking.value = true;
    let problem = null;
    if (!AVATAR_RULES.types.includes(file.type)) problem = 'Use a JPG, PNG or WebP image for the profile photo.';
    else if (file.size > AVATAR_RULES.maxMb * 1024 * 1024) problem = `This image is ${mb(file.size)}. The limit is ${AVATAR_RULES.maxMb} MB.`;
    else if (!(await measure(file))) problem = "This image can't be opened. Try a different file.";
    checking.value = false;
    errors.avatar = problem;
    if (!problem) emit('pick', 'avatar', file);
}
async function remove() {
    const ok = await confirmAction({
        title: 'Remove the profile photo?',
        description: `It's taken off ${whose.value} profile when you press Save changes. Customers see ${whose.value} initials instead.`,
        confirmLabel: 'Remove photo',
        tone: 'danger',
    });
    if (ok) {
        errors.avatar = null;
        emit('remove', 'avatar');
    }
}
function onChange(e) {
    take(e.target.files);
    e.target.value = '';
}
function onDrop(e) {
    drag.value = false;
    take(e.dataTransfer?.files);
}
</script>

<template>
    <div class="card mb-5 overflow-hidden" aria-label="Profile photo">
        <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:gap-4 sm:px-5">
            <div class="relative w-fit shrink-0" @dragover.prevent.stop="!disabled && (drag = true)" @dragleave.stop="drag = false" @drop.prevent.stop="onDrop">
                <button
                    type="button"
                    :disabled="disabled"
                    :aria-label="src ? 'Change profile photo' : 'Add profile photo'"
                    :class="cn('group/avatar relative block rounded-full outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2', drag && 'ring-2 ring-primary ring-offset-2')"
                    @click="input?.click()"
                >
                    <UserAvatar :name="name || '?'" :src="src" class="size-[72px] text-xl ring-4 ring-card sm:size-24 sm:text-2xl" />
                    <span class="absolute inset-1 grid place-items-center rounded-full bg-black/45 text-white opacity-0 transition-opacity group-hover/avatar:opacity-100 group-focus-visible/avatar:opacity-100">
                        <Camera class="size-5" />
                    </span>
                    <span v-if="avatar.progress != null" class="absolute inset-1 grid place-items-center rounded-full bg-black/55 text-sm font-semibold text-white" role="status">{{ avatar.progress }}%</span>
                </button>
                <span class="pointer-events-none absolute right-0 bottom-0 grid size-7 place-items-center rounded-full bg-primary text-primary-foreground shadow ring-2 ring-card">
                    <Camera class="size-3.5" />
                </span>
                <input ref="input" type="file" :accept="AVATAR_RULES.types.join(',')" class="sr-only" tabindex="-1" aria-hidden="true" @change="onChange" />
            </div>

            <div class="min-w-0 flex-1 sm:pb-1">
                <p class="truncate text-lg font-semibold tracking-tight sm:text-xl">{{ name || 'New artist' }}</p>
                <p class="flex min-w-0 items-center gap-1.5 text-sm text-muted-foreground">
                    <Store class="size-3.5 shrink-0" />
                    <span class="truncate">{{ shopName || 'Shop name not set' }}</span>
                </p>
                <p v-if="status" :class="cn('mt-1 text-xs font-medium', status === 'new' ? 'text-warning' : 'text-danger')">
                    {{ status === 'new' ? 'New photo, not saved yet' : 'Photo removed on save' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2 sm:pb-1">
                <Button variant="outline" size="sm" :loading="checking" loading-text="Checking" :disabled="disabled" title="Click or drop a square photo of the artist. JPG, PNG or WebP, up to 10 MB" @click="input?.click()">
                    <Camera /> {{ src ? 'Change photo' : 'Add photo' }}
                </Button>
                <Button v-if="status" variant="ghost" size="sm" :disabled="disabled" :title="avatar.file ? 'Keep the previous photo' : 'Keep the photo'" @click="emit('undo', 'avatar')">
                    <RotateCcw /> Undo
                </Button>
                <Button v-else-if="avatar.savedUrl" variant="ghost" size="icon-sm" class="text-danger hover:text-danger" :disabled="disabled" aria-label="Remove profile photo" title="Remove profile photo" @click="remove">
                    <Trash2 />
                </Button>
            </div>
        </div>

        <div v-if="errors.avatar" class="space-y-1 border-t px-4 py-2.5 sm:px-5" role="alert">
            <p class="flex items-start gap-1.5 text-[13px] font-medium text-danger">
                <AlertCircle class="mt-0.5 size-3.5 shrink-0" />
                <span class="min-w-0 flex-1">Profile photo: {{ errors.avatar }}</span>
                <button type="button" aria-label="Dismiss" class="grid size-5 shrink-0 place-items-center rounded text-muted-foreground hover:text-foreground" @click="errors.avatar = null"><X class="size-3.5" /></button>
            </p>
        </div>
    </div>
</template>
