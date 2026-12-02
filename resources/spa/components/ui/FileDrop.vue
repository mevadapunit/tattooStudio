<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { FileText, UploadCloud, X } from 'lucide-vue-next';

/**
 * Drop zone with previews. v-model: File (single) or File[] (multiple). `current` shows an existing
 * image URL until a new file is picked. `progress` (0-100) shows an upload bar.
 */
const model = defineModel({ type: [Object, Array, null], default: null });
const props = defineProps({
    accept: { type: String, default: 'image/*' },
    multiple: Boolean,
    maxMb: { type: Number, default: 10 },
    label: { type: String, default: 'Drop a file here or click to browse' },
    hint: { type: String, default: null },
    current: { type: [String, Array], default: null },
    progress: { type: Number, default: null },
    invalid: Boolean,
});
const emit = defineEmits(['error']);
const input = ref(null);
const over = ref(false);
const files = computed(() => (props.multiple ? model.value ?? [] : model.value ? [model.value] : []));
const urls = ref([]);
watch(files, (list) => {
    urls.value.forEach((u) => u && URL.revokeObjectURL(u));
    urls.value = list.map((f) => (f.type?.startsWith('image/') ? URL.createObjectURL(f) : null));
}, { immediate: true });
onBeforeUnmount(() => urls.value.forEach((u) => u && URL.revokeObjectURL(u)));

function take(list) {
    const ok = [...list].filter((f) => {
        if (f.size > props.maxMb * 1024 * 1024) {
            emit('error', `${f.name} is larger than ${props.maxMb} MB.`);
            return false;
        }
        return true;
    });
    if (!ok.length) return;
    model.value = props.multiple ? [...files.value, ...ok] : ok[0];
}
function remove(i) {
    model.value = props.multiple ? files.value.filter((_, j) => j !== i) : null;
}
const currents = computed(() => (props.current ? [].concat(props.current) : []));
</script>

<template>
    <div class="space-y-2">
        <button
            type="button"
            :class="[
                'flex w-full flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-4 py-6 text-center text-sm transition-colors',
                over ? 'border-primary bg-primary-soft/40' : invalid ? 'border-danger/60' : 'border-input hover:border-foreground/30 hover:bg-muted/40',
            ]"
            @click="input.click()"
            @dragover.prevent="over = true"
            @dragleave="over = false"
            @drop.prevent="over = false; take($event.dataTransfer.files)"
        >
            <UploadCloud class="size-6 text-muted-foreground" />
            <span class="font-medium">{{ label }}</span>
            <span v-if="hint" class="text-xs text-muted-foreground">{{ hint }}</span>
        </button>
        <input ref="input" type="file" class="hidden" :accept="accept" :multiple="multiple" @change="take($event.target.files); $event.target.value = ''" />

        <div v-if="progress !== null && progress < 100" class="h-1.5 overflow-hidden rounded-full bg-muted">
            <div class="h-full rounded-full bg-primary transition-[width]" :style="{ width: `${progress}%` }" />
        </div>

        <ul v-if="files.length || currents.length" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
            <li v-for="(f, i) in files" :key="`${f.name}-${i}`" class="group relative overflow-hidden rounded-lg border bg-muted">
                <img v-if="urls[i]" :src="urls[i]" :alt="f.name" class="aspect-square w-full object-cover" />
                <div v-else class="grid aspect-square place-items-center p-2 text-center text-xs text-muted-foreground"><FileText class="mb-1 size-5" />{{ f.name }}</div>
                <button type="button" class="absolute right-1 top-1 grid size-6 place-items-center rounded-full bg-black/60 text-white" :aria-label="`Remove ${f.name}`" @click="remove(i)">
                    <X class="size-3.5" />
                </button>
            </li>
            <template v-if="!files.length">
                <li v-for="u in currents" :key="u" class="overflow-hidden rounded-lg border bg-muted"><img :src="u" alt="Current file" class="aspect-square w-full object-cover" /></li>
            </template>
        </ul>
    </div>
</template>
