<script setup>
import { RouterView } from 'vue-router';
import { Toaster } from 'vue-sonner';
import 'vue-sonner/style.css';
import ConfirmHost from '@/components/ui/ConfirmHost.vue';
import NavigationProgress from '@/components/ui/NavigationProgress.vue';
</script>

<template>
    <a
        href="#main"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
    >
        Skip to content
    </a>
    <NavigationProgress />
    <RouterView />
    <ConfirmHost />
    <Toaster position="top-center" rich-colors close-button :toast-options="{ class: '!rounded-xl !font-sans !shadow-lg' }" />
</template>
