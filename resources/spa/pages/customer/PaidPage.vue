<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { CheckCircle2, XCircle } from 'lucide-vue-next';

/** Where Stripe sends a walk-in after paying by card on their own phone (QR at the counter). */
const route = useRoute();
const cancelled = computed(() => route.query.cancelled === '1');
</script>

<template>
    <div class="mx-auto max-w-md animate-rise px-4 py-10 text-center">
        <div :class="['mx-auto grid size-20 place-items-center rounded-full', cancelled ? 'bg-warning-soft text-warning' : 'bg-success-soft text-success']">
            <XCircle v-if="cancelled" class="size-10" />
            <CheckCircle2 v-else class="size-10" />
        </div>
        <h1 class="mt-6 text-2xl font-semibold tracking-tight">{{ cancelled ? 'Payment cancelled' : 'Payment received. Thank you!' }}</h1>
        <p class="mt-2 text-muted-foreground">{{ cancelled ? "You haven't been charged. Let the front desk know if you'd like to try again." : 'You can close this page and show your screen to the front desk.' }}</p>
    </div>
</template>
