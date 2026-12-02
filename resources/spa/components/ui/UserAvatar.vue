<script setup>
import { computed, ref, watch } from 'vue';
import { initials } from '@/lib/utils';
import { useMergedAttrs } from '@/lib/attrs';

/** Photo when there is one that loads, otherwise initials on a tint picked from the name. */
defineOptions({ inheritAttrs: false });
const props = defineProps({ name: { type: String, default: '' }, src: { type: String, default: null } });
const { cls, rest } = useMergedAttrs('relative inline-flex size-10 shrink-0 overflow-hidden rounded-full ring-2 ring-background');

const TINTS = ['bg-primary-soft text-primary', 'bg-accent-soft text-accent', 'bg-success-soft text-success', 'bg-muted text-foreground'];
const tint = computed(() => TINTS[[...props.name].reduce((a, c) => a + c.charCodeAt(0), 0) % TINTS.length]);
const failed = ref(false);
watch(() => props.src, () => (failed.value = false));
</script>

<template>
    <span :class="cls" v-bind="rest">
        <img v-if="src && !failed" :src="src" :alt="name" data-fallback="own" class="size-full object-cover" @error="failed = true" />
        <span v-else :class="['grid size-full place-items-center text-xs font-bold', tint]" aria-hidden="true">{{ initials(name) || '?' }}</span>
    </span>
</template>
