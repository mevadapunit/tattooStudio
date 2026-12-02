<script setup>
import { ArrowDown, ArrowUp, Trash2 } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

defineProps({ first: Boolean, last: Boolean });
const emit = defineEmits(['up', 'down', 'remove']);
</script>

<template>
    <div class="flex items-center gap-0.5">
        <slot />
        <Button size="icon-xs" variant="ghost" aria-label="Move up" :disabled="first" @click="emit('up')"><ArrowUp /></Button>
        <Button size="icon-xs" variant="ghost" aria-label="Move down" :disabled="last" @click="emit('down')"><ArrowDown /></Button>
        <Button size="icon-xs" variant="ghost" aria-label="Remove" class="hover:text-danger" @click="emit('remove')"><Trash2 /></Button>
    </div>
</template>
