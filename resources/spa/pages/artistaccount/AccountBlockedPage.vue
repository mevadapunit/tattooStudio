<script setup>
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { ShieldAlert } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { useRequest } from '@/composables/useRequest';
import StandaloneShell from '@/components/artistaccount/StandaloneShell.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Loader from '@/components/ui/Loader.vue';

/**
 * Public account-hold notice (Blade `artistblock` → block.blade.php). Where ArtistBlockChack sends
 * an artist whose account is on hold. Like Blade, a signed-in artist who isn't on hold goes on to
 * the studio dashboard.
 */
const router = useRouter();
const req = useRequest(() => api.get('/artist-account/hold'));
const signingOut = ref(false);

watch(req.data, (d) => {
    if (d?.signedIn && !d.held) router.replace('/studio');
});

async function signOut() {
    signingOut.value = true;
    await auth.logout().catch(() => {});
    router.replace('/sign-in');
}
</script>

<template>
    <StandaloneShell width="max-w-xl">
        <Card class="mx-auto max-w-lg overflow-hidden animate-rise">
            <div v-if="req.loading.value && !req.data.value" class="grid place-items-center py-20"><Loader /></div>
            <div v-else class="flex flex-col items-center px-6 py-14 text-center">
                <div class="mb-4 grid size-12 place-items-center rounded-xl bg-danger-soft text-danger animate-pop">
                    <ShieldAlert class="size-5" />
                </div>
                <h1 class="text-2xl font-semibold tracking-tight">Your account is on hold</h1>
                <p class="mt-2 max-w-sm text-[13px] text-muted-foreground">
                    You can't use the artist studio right now. Please contact the admin for further assistance.
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-2">
                    <Button :href="`mailto:${req.data.value?.contactEmail ?? 'info@tattoome.net'}`">Contact admin</Button>
                    <Button v-if="auth.user" variant="outline" :loading="signingOut" @click="signOut">Sign out</Button>
                    <Button v-else variant="outline" to="/login?role=artist">Back to sign in</Button>
                </div>
            </div>
        </Card>
    </StandaloneShell>
</template>
