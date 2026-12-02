<script setup>
import { ShieldOff } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import EmptyState from '@/components/ui/EmptyState.vue';

/** Friendly wall for Studio Admin (the API refuses money routes to the front desk). */
</script>

<template>
    <div v-if="auth.user?.studioAdmin" class="card">
        <EmptyState :icon="ShieldOff" title="Not available at the front desk" body="Payments, expenses and reports are only available to the artist account." />
    </div>
    <slot v-else />
</template>
