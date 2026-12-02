<script setup>
import { onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { auth } from '@/lib/auth';
import Spinner from '@/components/ui/Spinner.vue';

/**
 * /billing/subscription: the old admin.subscriptions URL served both roles (admin list for admins,
 * plan page for artists). Send each role to its own page.
 */
const router = useRouter();
onMounted(async () => {
    const user = await auth.load();
    const to = !user ? { path: '/sign-in', query: { next: '/billing/subscription' } } : user.role === 'ADMIN' ? '/admin/subscriptions' : user.role === 'ARTIST' ? '/studio/subscription' : auth.home(user);
    router.replace(to);
});
</script>

<template>
    <div class="grid min-h-dvh place-items-center"><Spinner class="size-6 text-muted-foreground" /></div>
</template>
