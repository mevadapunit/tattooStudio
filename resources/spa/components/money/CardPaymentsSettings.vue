<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { CheckCircle2, CreditCard, ExternalLink, Info, Loader2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';

/**
 * Settings › "Card payments": the artist connects their own Stripe account (Stripe's hosted
 * sign-up). Self-contained: the settings page mounts it when present (artists only).
 */
const props = defineProps({ returnPath: { type: String, default: '/studio/settings' } });
const route = useRoute();
const s = ref(null);
const pending = ref(true);
const going = ref(false);
onMounted(async () => {
    try {
        s.value = await api.get('/money/card-payments');
    } catch {
        s.value = { available: false, connected: false, ready: false, needsInfo: false };
    } finally {
        pending.value = false;
    }
});
async function go(to) {
    going.value = true;
    try {
        const r = await api.post(`/money/card-payments/${to}`, to === 'connect' ? { returnPath: props.returnPath } : undefined);
        window.location.assign(r.url);
    } catch (e) {
        toast.error(e.message);
        going.value = false;
    }
}
</script>

<template>
    <section class="card p-5 sm:p-6" aria-labelledby="card-pay-title">
        <div class="flex items-start gap-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><CreditCard class="size-5" /></span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="card-pay-title" class="text-base font-semibold">Card payments</h2>
                    <Badge v-if="s?.ready" tone="success">On</Badge>
                    <Badge v-else-if="s?.connected" tone="warning">Almost there</Badge>
                    <Badge v-else>Off</Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">Let customers pay deposits by card, Apple Pay or Google Pay. Bookings confirm instantly with no checking, and walk-ins can pay on their own phone. Money goes straight to your bank through Stripe.</p>
                <p v-if="pending" class="mt-4 flex items-center gap-2 text-sm text-muted-foreground"><Loader2 class="size-4 animate-spin" /> Checking…</p>
                <p v-else-if="!s?.available" class="mt-4 flex gap-2 rounded-xl bg-muted p-3 text-[13px] text-muted-foreground"><Info class="mt-0.5 size-4 shrink-0" /> Card payments aren't switched on for TattooMe yet. Customers can still pay you directly (Zelle, PayPal…).</p>
                <div v-else-if="s.ready" class="mt-4 flex flex-wrap items-center gap-3">
                    <p class="flex items-center gap-1.5 text-sm font-medium text-success"><CheckCircle2 class="size-4" /> Customers can pay you by card.</p>
                    <Button size="sm" variant="outline" :loading="going" loading-text="Opening" @click="go('dashboard')"><ExternalLink /> Payouts & refunds</Button>
                </div>
                <div v-else class="mt-4 space-y-3">
                    <p v-if="route.query.stripe === 'done' && s.connected" class="rounded-xl bg-warning-soft p-3 text-[13px]">Stripe is still checking your details. This usually takes a few minutes. If they ask for more, tap the button again.</p>
                    <ol class="space-y-1 text-[13px] text-muted-foreground">
                        <li>1. Tap the button. Stripe's secure page opens.</li>
                        <li>2. Enter your name, phone, bank account and last 4 of your SSN.</li>
                        <li>3. You come back here. Card payments switch on automatically.</li>
                    </ol>
                    <Button :loading="going" loading-text="Opening Stripe" @click="go('connect')"><CreditCard /> {{ s.connected ? 'Finish setting up card payments' : 'Turn on card payments' }}</Button>
                </div>
            </div>
        </div>
    </section>
</template>
