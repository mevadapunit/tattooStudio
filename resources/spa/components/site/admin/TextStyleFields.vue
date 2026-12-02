<script setup>
import { computed } from 'vue';
import ColorField from './ColorField.vue';
import PxField from './PxField.vue';
import SelectField from './SelectField.vue';
import { ALIGN, FONT_OPTIONS, TRANSFORM, WEIGHTS } from './options';

/** Font, size, weight, color, line height, alignment… of a text block. `set(patch)` merges into the style. */
const props = defineProps({ s: { type: Object, default: undefined } });
const emit = defineEmits(['set']);
const v = computed(() => props.s ?? {});
const set = (patch) => emit('set', patch);
</script>

<template>
    <div class="grid grid-cols-2 gap-3">
        <SelectField label="Font" :model-value="v.fontFamily" :options="FONT_OPTIONS" @update:model-value="set({ fontFamily: $event })" />
        <PxField label="Size" :model-value="v.fontSize" placeholder="16" @update:model-value="set({ fontSize: $event })" />
        <SelectField label="Weight" :model-value="v.fontWeight" :options="WEIGHTS" @update:model-value="set({ fontWeight: $event })" />
        <PxField label="Line height" :model-value="v.lineHeight" placeholder="22" @update:model-value="set({ lineHeight: $event })" />
        <ColorField label="Color" :model-value="v.color" @update:model-value="set({ color: $event })" />
        <SelectField label="Align" :model-value="v.textAlign" :options="ALIGN" @update:model-value="set({ textAlign: $event })" />
        <SelectField label="Letter case" :model-value="v.textTransform" :options="TRANSFORM" @update:model-value="set({ textTransform: $event })" />
        <PxField label="Letter spacing" :model-value="v.letterSpacing" placeholder="0" @update:model-value="set({ letterSpacing: $event })" />
        <SelectField label="Style" :model-value="v.fontStyle" :options="[{ value: '', label: 'Normal' }, { value: 'italic', label: 'Italic' }]" @update:model-value="set({ fontStyle: $event })" />
    </div>
</template>
