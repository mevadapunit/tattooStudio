<script setup>
import Input from '@/components/ui/Input.vue';

/** 6-digit authenticator / emailed code (numeric keypad, one-time-code autofill). */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: String, default: '' });
</script>

<template>
    <Input
        v-bind="$attrs"
        :model-value="model"
        inputmode="numeric"
        autocomplete="one-time-code"
        pattern="[0-9]*"
        maxlength="6"
        placeholder="123456"
        class="font-mono text-lg tracking-[0.3em]"
        @update:model-value="(v) => (model = v.replace(/\D/g, '').slice(0, 6))"
    />
</template>
