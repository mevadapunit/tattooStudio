<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { AlertTriangle, CheckCircle2, Clock, Hourglass, Landmark, LockKeyhole, ShieldAlert, XCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { useRequest } from '@/composables/useRequest';
import Logo from '@/components/brand/Logo.vue';
import Button from '@/components/ui/Button.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';

/** Public › /subscription/retry-payment/:token (from the failed-payment email). */
const route = useRoute();
const router = useRouter();
const token = computed(() => String(route.params.token));
const req = useRequest(() => api.get(`/billing/retry/${encodeURIComponent(token.value)}`));
const result = ref(null);
const busy = ref(false);
const final = computed(() => result.value ?? req.data.value);

const VIEW = {
    invalid: { icon: XCircle, tone: 'bg-danger-soft text-danger', title: "This link isn't valid" },
    expired: { icon: Clock, tone: 'bg-warning-soft text-warning', title: 'This retry link has expired' },
    resolved: { icon: CheckCircle2, tone: 'bg-success-soft text-success', title: 'Nothing to pay here' },
    not_allowed: { icon: ShieldAlert, tone: 'bg-warning-soft text-warning', title: "Retry isn't available" },
    unauthorized: { icon: LockKeyhole, tone: 'bg-danger-soft text-danger', title: 'Wrong account' },
    processing: { icon: Hourglass, tone: 'bg-primary-soft text-primary', title: 'Payment retry submitted' },
    failed: { icon: AlertTriangle, tone: 'bg-danger-soft text-danger', title: 'Payment retry failed' },
};
const view = computed(() => (req.error.value ? VIEW.invalid : (VIEW[final.value?.state] ?? VIEW.invalid)));
const message = computed(() => (req.error.value ? "We couldn't check this link. Please try again later." : (final.value?.message ?? '')));

// Not signed in as an artist: go to the artist login and come straight back.
watch(
    () => final.value?.state,
    (s) => s === 'unauthenticated' && router.replace({ path: '/login', query: { role: 'artist', next: route.fullPath } }),
    { immediate: true },
);

async function retry() {
    busy.value = true;
    try {
        const r = await api.post(`/billing/retry/${encodeURIComponent(token.value)}`);
        if (r.state === 'redirect' && r.url) {
            window.location.assign(r.url); // Stripe bank verification first
            return;
        }
        result.value = r;
    } catch (e) {
        toast.error(e.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="min-h-dvh bg-background">
        <header class="sticky top-0 z-30 border-b bg-background/80 backdrop-blur-xl">
            <div class="mx-auto flex h-14 max-w-4xl items-center justify-between px-4 sm:px-6">
                <Logo to="/" class="h-5 w-[112px]" />
                <ThemeToggle />
            </div>
        </header>
        <main id="main" class="mx-auto w-full max-w-4xl animate-page px-4 py-8 sm:px-6 sm:py-12">
            <div v-if="req.loading.value || final?.state === 'unauthenticated'" class="mx-auto max-w-md space-y-4">
                <Skeleton class="mx-auto size-14 rounded-2xl" />
                <Skeleton class="mx-auto h-6 w-56" />
                <Skeleton class="h-40 w-full rounded-2xl" />
            </div>

            <div v-else-if="req.error.value || final?.state !== 'ok'" class="mx-auto max-w-md animate-rise text-center">
                <div :class="['mx-auto mb-4 grid size-14 place-items-center rounded-2xl', view.tone]"><component :is="view.icon" class="size-7" /></div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ view.title }}</h1>
                <p class="mt-2 text-sm text-muted-foreground">{{ message }}</p>
                <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
                    <Button to="/studio/subscription">Go to subscription</Button>
                    <Button variant="outline" href="/">Home page</Button>
                </div>
            </div>

            <div v-else class="mx-auto max-w-md animate-rise">
                <div class="mb-6 text-center">
                    <div class="mx-auto mb-4 grid size-14 place-items-center rounded-2xl bg-primary-soft text-primary"><Landmark class="size-7" /></div>
                    <h1 class="text-2xl font-semibold tracking-tight">Confirm payment retry</h1>
                    <p class="mt-1 text-sm text-muted-foreground">By continuing, this amount will be charged to your registered bank account.</p>
                </div>
                <div class="card overflow-hidden">
                    <dl class="divide-y text-sm">
                        <div class="flex items-center justify-between gap-4 px-4 py-3">
                            <dt class="text-muted-foreground">Plan</dt>
                            <dd class="text-right"><span class="font-semibold">{{ final.planName }}</span></dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-4 py-3">
                            <dt class="text-muted-foreground">Amount</dt>
                            <dd class="text-right"><span class="tabular text-lg font-semibold">{{ money(final.amount ?? 0) }}</span></dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-4 py-3">
                            <dt class="text-muted-foreground">Failure reason</dt>
                            <dd class="text-right">{{ final.reason ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-4 py-3">
                            <dt class="text-muted-foreground">Retries left after this</dt>
                            <dd class="text-right">{{ Math.max(0, (final.attemptsLeft ?? 1) - 1) }}</dd>
                        </div>
                        <div v-if="final.expiresAt" class="flex items-center justify-between gap-4 px-4 py-3">
                            <dt class="text-muted-foreground">Link expires</dt>
                            <dd class="text-right">{{ fmtDateTime(final.expiresAt) }}</dd>
                        </div>
                    </dl>
                    <div class="space-y-2 border-t bg-muted/30 p-4">
                        <Button class="w-full" size="lg" :loading="busy" loading-text="Submitting payment" @click="retry">Confirm &amp; retry payment</Button>
                        <Button variant="ghost" class="w-full" to="/studio/subscription">Not now</Button>
                    </div>
                </div>
                <p class="mt-4 text-center text-xs text-muted-foreground">ACH payments take 6–7 business days to settle. You'll get an email with the result.</p>
            </div>
        </main>
    </div>
</template>
