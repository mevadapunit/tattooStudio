<script setup>
import { LINKS_LIST } from '@/lib/site/editor-model';
import Input from '@/components/ui/Input.vue';
import Switch from '@/components/ui/Switch.vue';

defineProps({ item: { type: Object, required: true } });
const emit = defineEmits(['set']);
</script>

<template>
    <div class="grid gap-2">
        <Input aria-label="Label" :model-value="item.label" maxlength="60" placeholder="Label" class="h-8 text-sm sm:h-8" @update:model-value="emit('set', { label: $event })" />
        <div class="flex items-center gap-2">
            <Input aria-label="Link" :model-value="item.href" maxlength="500" :list="LINKS_LIST" placeholder="/page or https://…" class="h-8 min-w-0 flex-1 font-mono text-xs sm:h-8" @update:model-value="emit('set', { href: $event })" />
            <label class="flex shrink-0 items-center gap-1.5 text-[11px] text-muted-foreground">
                <Switch :model-value="!!item.newTab" aria-label="Open in a new tab" @update:model-value="emit('set', { newTab: $event })" />
                New tab
            </label>
        </div>
    </div>
</template>
