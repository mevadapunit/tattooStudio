<script setup>
import { RouterView } from 'vue-router';
import { TM } from '@/lib/utils';
import Logo from '@/components/brand/Logo.vue';
import InkPattern from '@/components/brand/InkPattern.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';

const POINTS = [
    ['Verified', 'licensed artists'],
    ['Secure', 'bookings & deposits'],
    ['One place', 'quotes to aftercare'],
];
</script>

<template>
    <div class="grid min-h-dvh grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
        <!-- Brand panel, desktop only -->
        <aside class="relative hidden overflow-hidden bg-[#0d0d0d] text-white dark:bg-card lg:flex lg:flex-col lg:justify-between lg:p-12">
            <InkPattern class="absolute inset-0 size-full text-white/[0.07]" />
            <div class="absolute -bottom-40 -left-40 size-[34rem] rounded-full bg-[#2f7cff]/25 blur-[120px]" />
            <div class="absolute -right-24 top-24 size-72 rounded-full bg-[#f17c20]/15 blur-[100px]" />

            <Logo to="/" tone="onDark" class="relative h-7 w-[180px]" />

            <div class="relative max-w-md space-y-6">
                <p class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">Find your inspiration. Find your artist.</p>
                <p class="text-lg text-white/70">The tattoo community for artists and clients — discover work, request quotes and book with confidence.</p>
                <ul class="grid grid-cols-3 gap-4 border-t border-white/10 pt-6 text-sm">
                    <li v-for="[k, v] in POINTS" :key="k">
                        <p class="font-bold text-white">{{ k }}</p>
                        <p class="text-white/60">{{ v }}</p>
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-white/60">© TattooMe. All rights reserved.</p>
        </aside>

        <!-- Form column -->
        <div class="flex min-h-dvh min-w-0 flex-col">
            <header class="flex items-center justify-between px-4 py-4 sm:px-8">
                <Logo to="/" class="lg:invisible" />
                <ThemeToggle />
            </header>
            <main id="main" class="flex flex-1 items-start justify-center px-4 pb-12 pt-4 sm:items-center sm:px-8">
                <div class="w-full max-w-[26rem] animate-rise"><RouterView /></div>
            </main>
            <footer class="px-4 pb-6 text-center text-xs text-muted-foreground sm:px-8">
                <nav aria-label="Legal" class="inline-flex items-center gap-2">
                    <a :href="TM.legacy.privacy" class="hover:text-foreground hover:underline">Privacy Policy</a>
                    <span aria-hidden="true">·</span>
                    <a :href="TM.legacy.terms" class="hover:text-foreground hover:underline">Terms</a>
                </nav>
            </footer>
        </div>
    </div>
</template>
