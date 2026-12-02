<script setup>
import { SwitchRoot, SwitchThumb } from 'reka-ui';

const model = defineModel({ type: Boolean, default: false });
defineProps({ disabled: Boolean });
</script>

<template>
    <SwitchRoot
        v-model="model"
        :disabled="disabled"
        class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent bg-input transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-primary/25 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:bg-primary"
    >
        <SwitchThumb class="pointer-events-none block size-4 rounded-full bg-white shadow-sm transition-transform data-[state=checked]:translate-x-4" />
    </SwitchRoot>
</template>
