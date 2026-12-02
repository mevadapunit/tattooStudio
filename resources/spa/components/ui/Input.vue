<script setup>
import { ref } from 'vue';
import { useMergedAttrs } from '@/lib/attrs';
import { FIELD } from './fieldClass';

/** Text input with optional leading icon / trailing control slots. Use v-model. */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: String, default: '' });
const props = defineProps({ invalid: Boolean });
const slots = defineSlots();

const { cls, rest } = useMergedAttrs(() => [FIELD, 'h-10 sm:h-9', slots.leading && 'pl-9', slots.trailing && 'pr-10']);

const el = ref(null);
defineExpose({ focus: () => el.value?.focus() });
</script>

<template>
    <div class="relative">
        <span v-if="$slots.leading" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-foreground [&_svg]:size-4">
            <slot name="leading" />
        </span>
        <input ref="el" v-model="model" maxlength="191" :class="cls" v-bind="rest" :aria-invalid="props.invalid || undefined" />
        <span v-if="$slots.trailing" class="absolute inset-y-0 right-1.5 flex items-center"><slot name="trailing" /></span>
    </div>
</template>
