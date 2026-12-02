<script setup>
import { Mail, Smartphone } from 'lucide-vue-next';
import Badge from '@/components/ui/Badge.vue';

/** Pick how codes arrive: authenticator app (recommended) or email. */
defineProps({ emailHint: { type: String, default: null } });
const emit = defineEmits(['pick']);
const card = 'flex w-full items-start gap-3 rounded-xl border p-4 text-left transition-colors hover:border-primary hover:bg-primary-soft/40 focus-visible:outline-2 focus-visible:outline-primary';
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2">
        <button type="button" :class="card" @click="emit('pick', 'app')">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary [&_svg]:size-5"><Smartphone /></span>
            <span class="min-w-0">
                <span class="flex flex-wrap items-center gap-2 font-semibold">Authenticator app <Badge tone="success">Recommended</Badge></span>
                <span class="mt-1 block text-[13px] text-muted-foreground">Google Authenticator, Microsoft Authenticator, Authy… Codes work even without internet.</span>
            </span>
        </button>
        <button type="button" :class="card" @click="emit('pick', 'email')">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary [&_svg]:size-5"><Mail /></span>
            <span class="min-w-0">
                <span class="block font-semibold">Email code</span>
                <span class="mt-1 block text-[13px] text-muted-foreground">Each sign-in we email a 6-digit code to {{ emailHint ?? 'your account email' }}. No app needed.</span>
            </span>
        </button>
    </div>
</template>
