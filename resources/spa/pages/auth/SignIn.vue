<script setup>
import { RouterLink } from 'vue-router';
import { ChevronRight } from 'lucide-vue-next';
import { ROLE_OPTIONS } from '@/lib/auth/index';
</script>

<template>
    <div class="mb-7 space-y-2">
        <h1 class="text-2xl font-semibold tracking-tight sm:text-[1.75rem]">Log in with</h1>
        <p class="text-[15px] text-muted-foreground">Choose how you use TattooMe to continue.</p>
    </div>

    <ul class="space-y-3">
        <li v-for="(r, i) in ROLE_OPTIONS" :key="r.slug" class="animate-rise" :style="{ animationDelay: `${i * 60}ms` }">
            <RouterLink
                :to="{ path: '/login', query: { role: r.slug } }"
                class="card group flex items-center gap-4 p-4 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-lg hover:shadow-primary/5 focus-visible:-translate-y-0.5 active:translate-y-0 sm:p-5"
            >
                <span :class="['grid size-12 shrink-0 place-items-center rounded-xl transition-transform duration-200 group-hover:scale-105', r.tint]">
                    <component :is="r.icon" class="size-6" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block font-bold">{{ r.title }}</span>
                    <span class="mt-0.5 block text-sm leading-snug text-muted-foreground">{{ r.description }}</span>
                </span>
                <ChevronRight class="size-5 shrink-0 text-muted-foreground transition-transform duration-200 group-hover:translate-x-1 group-hover:text-primary" />
            </RouterLink>
        </li>
    </ul>

    <p class="mt-8 text-center text-sm text-muted-foreground">
        Need help signing in?
        <a href="mailto:info@tattoome.net" class="font-semibold text-foreground hover:underline">Contact support</a>
    </p>
</template>
