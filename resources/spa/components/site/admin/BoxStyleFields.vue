<script setup>
import { computed } from 'vue';
import ColorField from './ColorField.vue';
import MediaField from './MediaField.vue';
import NumberField from './NumberField.vue';
import PxField from './PxField.vue';
import Row from './Row.vue';
import SelectField from './SelectField.vue';
import TextField from './TextField.vue';
import { BG_POSITIONS } from './options';

/** Background, padding, border… of a section / columns / column. */
const props = defineProps({ s: { type: Object, default: undefined }, overlay: Boolean, pageImages: { type: Array, default: () => [] } });
const emit = defineEmits(['set']);
const v = computed(() => props.s ?? {});
const ov = computed(() => (v.value.overlay ?? '').split('/'));
const set = (patch) => emit('set', patch);
const knownPos = computed(() => !v.value.backgroundPosition || BG_POSITIONS.some((o) => o.value === v.value.backgroundPosition));
</script>

<template>
    <div class="space-y-3">
        <ColorField label="Background color" :model-value="v.backgroundColor" @update:model-value="set({ backgroundColor: $event })" />
        <Row label="Background image"><MediaField :model-value="v.backgroundImage" :page-images="pageImages" compact @update:model-value="set({ backgroundImage: $event || undefined })" /></Row>
        <div v-if="v.backgroundImage" class="grid grid-cols-2 gap-3">
            <SelectField v-if="knownPos" label="Image position" :model-value="v.backgroundPosition" :options="BG_POSITIONS" @update:model-value="set({ backgroundPosition: $event })" />
            <TextField v-else label="Image position" :model-value="v.backgroundPosition" placeholder="50% 50%" @update:model-value="set({ backgroundPosition: $event || undefined })" />
            <SelectField
                label="Image size"
                :model-value="v.backgroundSize"
                :options="[{ value: '', label: 'Cover' }, { value: 'contain', label: 'Contain' }, { value: 'auto', label: 'Original' }]"
                @update:model-value="set({ backgroundSize: $event })"
            />
        </div>
        <TextField label="Background gradient" :model-value="v.backgroundGradient" placeholder="linear-gradient(#000, #333)" mono @update:model-value="set({ backgroundGradient: $event || undefined })" />
        <div v-if="overlay" class="grid grid-cols-2 gap-3">
            <ColorField label="Overlay color" :model-value="ov[0] || undefined" @update:model-value="set({ overlay: $event ? `${$event}/${ov[1] || '0.5'}` : undefined })" />
            <NumberField
                label="Overlay opacity"
                :model-value="ov[1] ? Number(ov[1]) : undefined"
                :min="0"
                :max="1"
                :step="0.05"
                @update:model-value="set({ overlay: $event === undefined ? undefined : `${ov[0] || 'rgb(0, 0, 0)'}/${$event}` })"
            />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <PxField label="Padding top" :model-value="v.paddingTop" @update:model-value="set({ paddingTop: $event })" />
            <PxField label="Padding bottom" :model-value="v.paddingBottom" @update:model-value="set({ paddingBottom: $event })" />
            <PxField label="Padding left" :model-value="v.paddingLeft" @update:model-value="set({ paddingLeft: $event })" />
            <PxField label="Padding right" :model-value="v.paddingRight" @update:model-value="set({ paddingRight: $event })" />
            <PxField label="Min height" :model-value="v.minHeight" @update:model-value="set({ minHeight: $event })" />
            <PxField label="Corner radius" :model-value="v.borderRadius" @update:model-value="set({ borderRadius: $event })" />
        </div>
        <TextField label="Border" :model-value="v.border" placeholder="1px solid #dddddd" mono @update:model-value="set({ border: $event || undefined })" />
        <TextField label="Shadow" :model-value="v.boxShadow" placeholder="0 4px 12px rgba(0,0,0,.15)" mono @update:model-value="set({ boxShadow: $event || undefined })" />
        <ColorField label="Text color" :model-value="v.color" @update:model-value="set({ color: $event })" />
    </div>
</template>
