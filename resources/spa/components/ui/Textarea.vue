<script setup>
import { computed } from 'vue';
import { useMergedAttrs } from '@/lib/attrs';
import { FIELD } from './fieldClass';

/** Multi-line text; shows "120 / 2000" once past 80% of maxlength. */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: String, default: '' });
const props = defineProps({ invalid: Boolean, maxlength: { type: Number, default: 5000 } });
const { cls, rest } = useMergedAttrs(`${FIELD} min-h-28 py-2.5 leading-relaxed`);
const len = computed(() => (model.value ?? '').length);
const near = computed(() => len.value >= props.maxlength * 0.8);
</script>

<template>
    <div class="relative">
        <textarea v-model="model" :maxlength="maxlength" :class="[cls, near && 'pb-6']" v-bind="rest" :aria-invalid="invalid || undefined" />
        <span v-if="near" aria-live="polite" :class="['tabular pointer-events-none absolute bottom-1.5 right-2.5 text-[11px]', len >= maxlength ? 'text-danger' : 'text-muted-foreground']">
            {{ len }} / {{ maxlength }}
        </span>
    </div>
</template>
