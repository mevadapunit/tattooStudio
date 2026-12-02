<script setup>
import NumberField from './NumberField.vue';

/** Space above / below a block (recorded margins). */
const props = defineProps({ m: { type: Array, default: undefined } });
const emit = defineEmits(['set']);
const above = (x) => emit('set', x === undefined && props.m?.[1] === undefined ? undefined : [x ?? 0, props.m?.[1] ?? 16]);
const below = (x) => emit('set', x === undefined && props.m?.[0] === undefined ? undefined : [props.m?.[0] ?? 0, x ?? 16]);
</script>

<template>
    <div class="grid grid-cols-2 gap-3">
        <NumberField label="Space above" unit="px" :model-value="m?.[0]" placeholder="Auto" @update:model-value="above" />
        <NumberField label="Space below" unit="px" :model-value="m?.[1]" placeholder="Auto" @update:model-value="below" />
    </div>
</template>
