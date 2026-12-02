<script setup>
import { AlertCircle, CheckCircle2, Trash2 } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Spinner from '@/components/ui/Spinner.vue';
import DocThumb from '@/components/artists/DocThumb.vue';

/** One licence document: current file, drop zone for a new one, AI date-reading status and the date field (slot). */
const props = defineProps({
    title: { type: String, required: true },
    file: { type: Object, default: null },
    existing: { type: Object, default: null },
    progress: { type: Number, default: null },
    ai: { type: Object, default: null },
});
const emit = defineEmits(['pick', 'remove', 'error']);
</script>

<template>
    <div class="space-y-3 rounded-xl border p-4">
        <p class="text-sm font-medium">{{ title }}</p>
        <div v-if="existing && !file" :class="cn('flex items-center gap-3 rounded-lg border p-2.5', existing.missing ? 'border-dashed border-warning/40 bg-warning-soft/40' : 'bg-muted/30')">
            <DocThumb :file="existing" class="size-12 rounded-md" />
            <div class="min-w-0 flex-1">
                <template v-if="existing.missing">
                    <p class="text-[13px] font-medium text-warning">File missing</p>
                    <p class="text-xs text-muted-foreground">The saved file can't be found. Upload it again below.</p>
                </template>
                <template v-else>
                    <a :href="existing.url" target="_blank" rel="noopener" class="block truncate text-[13px] font-medium text-primary hover:underline">View current file</a>
                    <p class="text-xs text-muted-foreground">Drop a new file below to replace it.</p>
                </template>
            </div>
            <Button variant="ghost" size="icon-sm" :aria-label="`Remove ${title}`" :title="`Remove ${title}`" @click="emit('remove')"><Trash2 /></Button>
        </div>
        <FileDrop
            :model-value="file"
            accept="image/*,application/pdf"
            :progress="progress"
            :label="existing ? 'Replace file' : 'Drop a file or click to browse'"
            hint="Image or PDF, up to 10 MB"
            @update:model-value="(f) => emit('pick', f)"
            @error="(m) => emit('error', m)"
        />
        <p v-if="ai?.status === 'reading'" class="inline-flex items-center gap-2 text-xs text-muted-foreground"><Spinner class="size-3.5" /> Reading the expiry date with AI…</p>
        <p v-if="ai?.status === 'ok'" class="inline-flex items-center gap-1.5 text-xs font-medium text-success"><CheckCircle2 class="size-3.5" /> Date read: {{ ai.text }}. Check it before saving.</p>
        <p v-if="ai?.status === 'fail'" class="inline-flex items-center gap-1.5 text-xs font-medium text-warning"><AlertCircle class="size-3.5" /> Couldn't read the date. Please enter it manually.</p>
        <p v-if="ai?.status === 'off'" class="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
            <AlertCircle class="size-3.5" /> Automatic date reading isn't switched on yet. Please enter the date below.
        </p>
        <slot />
    </div>
</template>
