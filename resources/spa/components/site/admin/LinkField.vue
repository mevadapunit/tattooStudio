<script setup>
import { LINKS_LIST } from '@/lib/site/editor-model';
import TextField from './TextField.vue';

/** Link address with suggestions from the site's pages (datalist rendered once by the editor). */
defineProps({ label: { type: String, default: 'Link' }, modelValue: { type: String, default: '' }, hint: { type: String, default: null } });
const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <TextField
        :label="label"
        :model-value="modelValue"
        :maxlength="2048"
        :list="LINKS_LIST"
        placeholder="/page, https://…, mailto:, #section"
        :hint="hint"
        mono
        @update:model-value="emit('update:modelValue', $event)"
    />
</template>
