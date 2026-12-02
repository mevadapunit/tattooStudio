<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { useRoute } from 'vue-router';
import { AtSign, Camera as Instagram, CheckCircle2, Clock, Link2Off, Phone, Store, TimerOff, UserRound, XCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import { phoneHref } from '@/lib/customers';
import { useRequest } from '@/composables/useRequest';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * Public landing for referral emails (tattoome-next PublicReferral): accept → confirm, `?action=reject`
 * → reject, plus the confirmed / already-joined / rejected / expired states. Old email links
 * (/referral-accept/:token, /referral-reject/:token, …) redirect here.
 */
const props = defineProps({ token: { type: String, required: true } });
const route = useRoute();

const token = computed(() => {
    let v = props.token;
    try {
        v = decodeURIComponent(v);
    } catch {
        /* already decoded */
    }
    return encodeURIComponent(v);
});
const wantsReject = computed(() => route.query.action === 'reject');
const done = ref(null);
const busy = ref(null);

const q = useRequest(() => api.get(`/public/referrals/${token.value}`), { deps: () => token.value });
const r = computed(() => q.data.value);

const view = computed(() => {
    if (done.value === 'accepted') return 'accepted-now';
    if (done.value === 'rejected') return 'rejected-now';
    if (q.error.value) return 'invalid';
    if (!r.value) return 'loading';
    const s = r.value.state;
    if (s === 'pending') return wantsReject.value ? 'reject' : 'pending';
    if (s === 'confirmed') return 'confirmed';
    if (s === 'accepted') return 'accepted';
    return 'expired';
});

async function act(kind) {
    busy.value = kind;
    try {
        await api.post(`/public/referrals/${token.value}/${kind === 'accept' ? 'confirm' : 'reject'}`);
        done.value = kind === 'accept' ? 'accepted' : 'rejected';
    } catch (e) {
        toast.error(e.message);
        q.reload();
    } finally {
        busy.value = null;
    }
}

// Countdown to expiry.
const now = ref(Date.now());
const timer = setInterval(() => (now.value = Date.now()), 1000);
onBeforeUnmount(() => clearInterval(timer));
const left = computed(() => (r.value?.expiresAt ? Math.max(0, new Date(r.value.expiresAt).getTime() - now.value) : null));
const parts = computed(() => {
    const l = left.value ?? 0;
    return [
        { v: Math.floor(l / 86400000), l: 'days' },
        { v: Math.floor((l % 86400000) / 3600000), l: 'hours' },
        { v: Math.floor((l % 3600000) / 60000), l: 'min' },
        { v: Math.floor((l % 60000) / 1000), l: 'sec' },
    ];
});
const urgent = computed(() => left.value !== null && left.value < 86400000);

const details = computed(() => {
    const x = r.value;
    if (!x) return [];
    return [
        { icon: UserRound, label: 'Referred by', value: x.referrer.name },
        ...(x.referrer.shopName ? [{ icon: Store, label: 'Shop', value: x.referrer.shopName }] : []),
        ...(x.referrer.phone ? [{ icon: Phone, label: 'Phone', value: x.referrer.phone, href: phoneHref(x.referrer.phone), tabular: true }] : []),
        ...(x.referrer.instagram
            ? [{ icon: Instagram, label: 'Instagram', value: `@${x.referrer.instagram.replace(/^https?:\/\/(www\.)?instagram\.com\//i, '').replace(/\/$/, '')}`, href: x.referrer.instagram, external: true }]
            : []),
        { icon: AtSign, label: 'Your email', value: x.email, breakAll: true },
    ];
});

const TONE = { success: 'bg-success-soft text-success', danger: 'bg-danger-soft text-danger', warning: 'bg-warning-soft text-warning', neutral: 'bg-muted text-muted-foreground' };
const card = computed(() => {
    const x = r.value;
    switch (view.value) {
        case 'invalid':
            return { icon: Link2Off, tone: 'danger', title: "This referral link isn't valid", body: 'The link may be incomplete or incorrect. Open the latest email from TattooMe, or ask the artist who referred you to send it again.' };
        case 'accepted-now':
            return {
                icon: CheckCircle2,
                tone: 'success',
                title: 'Referral accepted!',
                body: `Thanks${x ? `, ${x.firstName}` : ''}. Complete your signup to join TattooMe${x ? ` — ${x.referrer.name} will be credited when you become a paying member` : ''}.`,
            };
        case 'confirmed':
            return { icon: CheckCircle2, tone: 'success', title: "You've already accepted this referral", body: `Your referral from ${x.referrer.name} is confirmed. Finish your signup to join TattooMe.` };
        case 'accepted':
            return { icon: UserRound, tone: 'success', title: "You're already on TattooMe", body: `This referral from ${x.referrer.name} has been accepted and linked to your artist account.` };
        case 'rejected-now':
            return { icon: XCircle, tone: 'neutral', title: 'Referral rejected', body: "We won't send you more emails about this referral. If you change your mind, you can request an artist account any time." };
        case 'expired':
            return {
                icon: TimerOff,
                tone: 'warning',
                title: x?.state === 'rejected' ? 'This referral was rejected' : 'This referral has expired',
                body: `This referral${x ? ` from ${x.referrer.name}` : ''} is no longer available. You can still request an artist account on your own.`,
            };
        default:
            return null;
    }
});
</script>

<template>
    <div class="mx-auto max-w-lg px-4 py-10 sm:py-14">
        <div v-if="view === 'loading'" class="card space-y-4 p-6" aria-busy="true">
            <Skeleton class="h-3 w-28" />
            <Skeleton class="h-7 w-3/4" />
            <Skeleton class="h-4 w-full" />
            <Skeleton class="h-40 w-full rounded-xl" />
            <Skeleton class="h-20 w-full rounded-xl" />
        </div>

        <div v-else-if="(view === 'pending' || view === 'reject') && r" class="card animate-rise overflow-hidden">
            <div class="border-b bg-muted/30 px-5 py-5 sm:px-6">
                <p class="text-xs font-semibold uppercase tracking-wide text-primary">You've been referred</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ view === 'reject' ? 'Reject this referral?' : 'Confirm referral acceptance' }}</h1>
                <p class="mt-1.5 text-sm text-muted-foreground">
                    Hi {{ r.firstName }}, <strong class="text-foreground">{{ r.referrer.name }}</strong> invited you to join TattooMe, the software built specifically for tattoo artists.
                </p>
            </div>
            <div class="space-y-4 px-5 py-5 sm:px-6">
                <dl class="divide-y rounded-xl border">
                    <div v-for="(row, i) in details" :key="row.label" class="stagger flex items-center gap-3 px-4 py-3" :style="{ '--i': i }">
                        <component :is="row.icon" class="size-4 shrink-0 text-muted-foreground" />
                        <dt class="w-24 shrink-0 text-[13px] text-muted-foreground">{{ row.label }}</dt>
                        <dd class="min-w-0 flex-1 text-sm font-medium">
                            <a v-if="row.external" :href="row.href" target="_blank" rel="noreferrer" class="text-primary hover:underline">{{ row.value }}</a>
                            <a v-else-if="row.href" :href="row.href" class="tabular hover:underline">{{ row.value }}</a>
                            <span v-else :class="row.breakAll && 'break-all'">{{ row.value }}</span>
                        </dd>
                    </div>
                </dl>

                <div v-if="left !== null" :class="cn('rounded-xl border p-4', urgent ? 'border-warning/40 bg-warning-soft' : 'bg-muted/30')">
                    <p class="flex items-center gap-1.5 text-[13px] font-medium">
                        <Clock :class="cn('size-4', urgent ? 'text-warning' : 'text-muted-foreground')" />
                        {{ left <= 0 ? 'Expired' : urgent ? 'Expires today' : 'Expires in' }}
                    </p>
                    <div class="mt-2 grid grid-cols-4 gap-2" aria-live="off">
                        <div v-for="p in parts" :key="p.l" class="rounded-lg bg-card px-2 py-2 text-center shadow-[var(--shadow-card)]">
                            <p class="tabular text-xl font-semibold tracking-tight">{{ String(p.v).padStart(2, '0') }}</p>
                            <p class="text-[11px] uppercase tracking-wide text-muted-foreground">{{ p.l }}</p>
                        </div>
                    </div>
                </div>

                <Alert v-if="view === 'reject'" tone="warning" title="Are you sure?">
                    {{ r.referrer.name }} won't receive credit for referring you. You can still request an artist account on your own later.
                </Alert>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <template v-if="view === 'reject'">
                    <Button variant="outline" :to="`/referral/${token}`" :disabled="!!busy">Go back</Button>
                    <Button variant="danger" :loading="busy === 'reject'" loading-text="Rejecting" @click="act('reject')">Yes, reject referral</Button>
                </template>
                <template v-else>
                    <Button variant="outline" to="/" :disabled="!!busy">Cancel</Button>
                    <Button :loading="busy === 'accept'" loading-text="Accepting" @click="act('accept')"><CheckCircle2 /> Accept referral</Button>
                </template>
            </div>
            <p v-if="view === 'pending'" class="px-5 pb-4 text-center text-xs text-muted-foreground sm:px-6">
                Not interested?
                <RouterLink :to="`/referral/${token}?action=reject`" class="font-medium underline-offset-4 hover:underline">Reject this referral</RouterLink>
            </p>
        </div>

        <div v-else-if="card" class="card flex animate-rise flex-col items-center px-6 py-10 text-center">
            <span :class="cn('grid size-14 animate-pop place-items-center rounded-full', TONE[card.tone])">
                <component :is="card.icon" class="size-7" />
            </span>
            <h1 class="mt-5 text-2xl font-semibold tracking-tight">{{ card.title }}</h1>
            <p class="mt-2 max-w-sm text-sm text-muted-foreground">{{ card.body }}</p>
            <div class="mt-6 flex flex-wrap justify-center gap-2">
                <Button v-if="view === 'invalid'" variant="outline" to="/">Go to TattooMe</Button>
                <Button v-else-if="view === 'accepted-now' || view === 'confirmed'" size="lg" to="/join-as-artist">Complete your signup</Button>
                <Button v-else-if="view === 'accepted'" to="/login?role=artist">Sign in</Button>
                <Button v-else variant="outline" to="/join-as-artist">Request an artist account</Button>
            </div>
        </div>
    </div>
</template>
