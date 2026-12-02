<script setup>
import { useMergedAttrs } from '@/lib/attrs';
import { FIELD } from './fieldClass';

/** Native date / datetime-local / time input in the kit's look. v-model is "yyyy-MM-dd" (or the native format). */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: String, default: '' });
defineProps({ type: { type: String, default: 'date' }, invalid: Boolean });
const { cls, rest } = useMergedAttrs(`${FIELD} h-10 sm:h-9 tabular`);
</script>

<template>
    <input v-model="model" :type="type" :class="cls" v-bind="rest" :aria-invalid="invalid || undefined" />
</template>
