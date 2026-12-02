<script setup>
import { RouterView } from 'vue-router';
import Logo from '@/components/brand/Logo.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';

/** Public email-link pages (consent / medical form): logo bar, centred column, no panel chrome. */
const year = new Date().getFullYear();
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-background">
        <header class="sticky top-0 z-30 border-b bg-background/80 backdrop-blur-xl">
            <div class="mx-auto flex h-14 max-w-4xl items-center justify-between px-4 sm:px-6">
                <Logo class="h-5 w-[112px]" />
                <ThemeToggle />
            </div>
        </header>
        <main id="main" class="mx-auto w-full max-w-4xl flex-1 animate-page px-4 py-8 sm:px-6 sm:py-12">
            <RouterView />
        </main>
        <footer class="px-4 pb-6 text-center text-xs text-muted-foreground">© {{ year }} TattooMe</footer>
    </div>
</template>
