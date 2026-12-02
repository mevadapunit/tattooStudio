<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { LogOut } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import Logo from '@/components/brand/Logo.vue';
import Button from '@/components/ui/Button.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';

/**
 * Minimal page frame (logo, theme, sign out) for the artist pages that sit outside the panel:
 * the license agreement (before the artist may use the panel) and the account-hold notice.
 */
defineProps({ width: { type: String, default: 'max-w-3xl' } });
const router = useRouter();
const signingOut = ref(false);

async function signOut() {
    signingOut.value = true;
    await auth.logout().catch(() => {});
    router.replace('/sign-in');
}
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-background">
        <header class="sticky top-0 z-30 border-b bg-background/85 backdrop-blur-xl">
            <div :class="['mx-auto flex h-14 items-center justify-between gap-3 px-4 sm:px-6', width]">
                <Logo />
                <div class="flex items-center gap-1.5">
                    <ThemeToggle />
                    <Button v-if="auth.user" variant="ghost" size="sm" :loading="signingOut" @click="signOut"><LogOut /> Sign out</Button>
                </div>
            </div>
        </header>
        <main id="main" :class="['mx-auto w-full flex-1 px-4 py-8 sm:px-6 sm:py-10', width]">
            <slot />
        </main>
        <footer class="px-4 pb-6 text-center text-xs text-muted-foreground">© {{ new Date().getFullYear() }} TattooMe. All rights reserved.</footer>
    </div>
</template>
