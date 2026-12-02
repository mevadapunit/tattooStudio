<script setup>
import { computed } from 'vue';
import { Compass } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import Button from '@/components/ui/Button.vue';

const home = computed(() => auth.home());
</script>

<template>
    <main id="main" class="grid min-h-dvh place-items-center px-6">
        <div class="flex max-w-sm animate-rise flex-col items-center text-center">
            <div class="mb-5 grid size-14 place-items-center rounded-2xl bg-primary-soft text-primary"><Compass class="size-7" /></div>
            <p class="tabular text-sm font-semibold text-primary">404</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">This page doesn't exist</h1>
            <p class="mt-2 text-[15px] text-muted-foreground">It may have moved while we bring the classic pages over to the new design.</p>
            <Button :to="home" class="mt-6">{{ auth.user ? 'Go to my dashboard' : 'Go to sign in' }}</Button>
        </div>
    </main>
</template>
