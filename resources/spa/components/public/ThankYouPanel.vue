<script setup>
import { RouterLink } from 'vue-router';
import { cn } from '@/lib/utils';

/**
 * Laravel's thank-you box (tattoome-next components/site/forms/site-hero.tsx ThankYouPanel): thumbs-up circle,
 * "Thank You!", one line, buttons. actions: [{ to, label, primary?, icon? }]
 */
defineProps({
    title: { type: String, default: 'Thank You!' },
    actions: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="mx-auto max-w-xl py-6 sm:py-12">
        <div class="card animate-rise px-6 py-10 text-center sm:px-10">
            <div class="mx-auto mb-6 grid size-16 place-items-center rounded-full bg-success-soft text-success">
                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 31 30" fill="none" aria-hidden="true">
                    <path
                        d="M7.917 12.917V26.25c0 .442-.176.866-.489 1.179a1.667 1.667 0 0 1-1.178.488H2.917a1.667 1.667 0 0 1-1.179-.488 1.667 1.667 0 0 1-.488-1.179V14.583c0-.442.176-.866.488-1.178a1.667 1.667 0 0 1 1.179-.488h5Zm0 0a6.667 6.667 0 0 0 6.666-6.667V4.583a3.333 3.333 0 0 1 6.667 0v8.334h5a3.333 3.333 0 0 1 3.333 3.333l-1.666 8.333c-.24 1.023-.695 1.9-1.296 2.502-.601.601-1.316.893-2.038.832H12.917a5 5 0 0 1-5-5"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ title }}</h1>
            <p class="mx-auto mt-3 max-w-md text-pretty text-muted-foreground"><slot /></p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <RouterLink
                    v-for="a in actions"
                    :key="a.to"
                    :to="a.to"
                    :class="
                        cn(
                            'inline-flex h-11 items-center justify-center gap-2 rounded-lg px-5 text-[15px] font-medium transition-[filter,background-color] [&_svg]:size-4',
                            a.primary ? 'bg-primary text-primary-foreground hover:brightness-[1.06]' : 'border bg-card shadow-xs hover:bg-muted/70',
                        )
                    "
                >
                    <component :is="a.icon" v-if="a.icon" />
                    {{ a.label }}
                </RouterLink>
            </div>
        </div>
    </div>
</template>
