<script setup>
import { RotateCw } from 'lucide-vue-next';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';

defineProps({ what: { type: String, required: true } });
defineEmits(['retry']);
</script>

<template>
    <Alert tone="danger" :title="`Couldn't load ${what}`">
        <p>Check your connection and try again.</p>
        <Button size="sm" variant="outline" class="mt-2" @click="$emit('retry')"><RotateCw /> Try again</Button>
    </Alert>
</template>
