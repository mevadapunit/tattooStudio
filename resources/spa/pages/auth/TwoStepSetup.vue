<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { LogOut, ShieldCheck } from 'lucide-vue-next';
import { auth } from '@/lib/auth.js';
import { confirmAction } from '@/lib/confirm';
import { ROLE_HOME, setUser } from '@/lib/auth/index';
import Button from '@/components/ui/Button.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import EmailSetupFlow from '@/components/auth/EmailSetupFlow.vue';
import MethodChooser from '@/components/auth/MethodChooser.vue';
import TwoFactorSetupFlow from '@/components/auth/TwoFactorSetupFlow.vue';

/** Admin / sales accounts land here until two-step login is on. Only sign-out is offered besides. */
const router = useRouter();
const started = ref(null);
const user = computed(() => auth.user);
const ready = ref(false);

onMounted(async () => {
    await auth.load();
    if (!auth.user) return router.replace('/sign-in');
    if (!auth.user.twoFactorSetupRequired) return router.replace(ROLE_HOME[auth.user.role] ?? '/');
    ready.value = true;
});

function done(u) {
    setUser(u);
    router.replace(ROLE_HOME[u.role] ?? '/');
}
async function signOut() {
    if (!(await confirmAction({ title: 'Sign out of TattooMe?', description: "You'll need to sign in again and finish this setup before using your panel.", confirmLabel: 'Sign out', tone: 'danger' }))) return;
    await auth.logout();
    window.location.assign('/sign-in');
}
</script>

<template>
    <Skeleton v-if="!ready" class="h-96 w-full" />
    <div v-else class="space-y-6">
        <div class="space-y-2">
            <div class="mb-4 grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary [&_svg]:size-6"><ShieldCheck /></div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-[1.75rem]">Set up two-step login</h1>
            <p class="text-[15px] text-muted-foreground">
                {{ user.role === 'ADMIN' ? 'Admin' : 'Sales' }} accounts must use two-step login. Choose an authenticator app on your phone, or codes sent to your email.
            </p>
        </div>
        <div v-if="started" class="space-y-4">
            <TwoFactorSetupFlow v-if="started === 'app'" @cancel="started = null" @done="done" />
            <EmailSetupFlow v-else :email-hint="user.email" @cancel="started = null" @done="done" />
        </div>
        <MethodChooser v-else :email-hint="user.email" @pick="(m) => (started = m)" />
        <Button variant="ghost" class="w-full" @click="signOut"><LogOut /> Sign out</Button>
    </div>
</template>
