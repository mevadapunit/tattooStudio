<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { ArrowRight, CalendarClock, CircleSlash, CreditCard, ExternalLink, Gift, History, Landmark, MoreHorizontal, Pencil, Plus, Receipt, RefreshCw, Star } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { fmtDate, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import Modal from '@/components/ui/Modal.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Tabs from '@/components/ui/Tabs.vue';
import BankAccountCard from '@/components/billing/BankAccountCard.vue';
import FeatureMatrix from '@/components/billing/FeatureMatrix.vue';
import LinkBankModal from '@/components/billing/LinkBankModal.vue';
import PricingGrid from '@/components/billing/PricingGrid.vue';
import SubscriptionPill from '@/components/billing/SubscriptionPill.vue';
import { perMonth } from '@/components/billing/billing';
import { useLocalList } from '@/components/billing/localList';

/** Artist › Subscription & billing. */
const studioAdmin = computed(() => Boolean(auth.user?.studioAdmin));
const d = ref(null);
const loading = ref(true);
const error = ref(null);
let timer = null;
async function load() {
    try {
        d.value = await api.get('/billing/me');
        error.value = null;
    } catch (e) {
        error.value = e;
    } finally {
        loading.value = false;
    }
    // ACH settles over days; keep the page fresh while something is in flight.
    clearTimeout(timer);
    if (['processing', 'verification', 'retrying'].includes(d.value?.banner?.kind)) timer = setTimeout(load, 15000);
}
if (!studioAdmin.value) load();
onBeforeUnmount(() => clearTimeout(timer));

const primary = computed(() => d.value?.banks[0] ?? null);
const cur = computed(() => d.value?.activePaid ?? d.value?.current ?? null);
const currentId = computed(() => d.value?.activePaid?.planId ?? (d.value?.current?.usable ? d.value.current.planId : null));

// ── Modals ──
const purchase = ref(null);
const bankModal = ref({ open: false, mode: 'link', bank: null, thenPlan: null });
const limitedOpen = ref(false);
const retryOpen = ref(false);
const trialOpen = ref(false);
const historyOpen = ref(false);

watch(
    () => d.value?.notice,
    (n) => n && toast.info(n.message, { id: 'moved-to-limited' }),
);
const trialSubId = computed(() => (d.value?.trialExpired ? (d.value.trialEndedId ?? d.value.current?.id ?? null) : null));
watch(trialSubId, (id) => {
    if (!id) return;
    let seen = false;
    try {
        seen = Boolean(localStorage.getItem(`tm:trial-modal:${id}`));
    } catch {}
    if (!seen) trialOpen.value = true;
});
function closeTrial() {
    try {
        if (trialSubId.value) localStorage.setItem(`tm:trial-modal:${trialSubId.value}`, '1');
    } catch {}
    trialOpen.value = false;
}
function comparePlans() {
    closeTrial();
    document.getElementById('compare')?.scrollIntoView({ behavior: 'smooth' });
}

function openLink(mode, bank = null, thenPlan = null) {
    bankModal.value = { open: true, mode, bank, thenPlan };
}
function linked() {
    const then = bankModal.value.thenPlan;
    load().then(() => then && setTimeout(() => openPurchase(then), 400));
}
function choose(p) {
    primary.value ? openPurchase(p) : openLink('link', null, p);
}

function actionFor(p) {
    switch (p.state) {
        case 'current':
            return { label: 'Your current plan', variant: 'soft', disabled: true };
        case 'limited_active':
            return { label: 'Limited Access active', variant: 'soft', disabled: true };
        case 'trial_active':
            return { label: 'Free trial active', variant: 'soft', disabled: true };
        case 'unavailable':
            return { label: 'Available after your plan ends', variant: 'outline', disabled: true };
        case 'continue_limited':
            return { label: 'Continue with Limited Access', variant: 'outline', run: () => (limitedOpen.value = true) };
        default: {
            const paid = d.value?.activePaid;
            const label = !paid ? 'Subscribe' : p.price > paid.price ? `Upgrade to ${p.name}` : `Switch to ${p.name}`;
            return { label, variant: paid && p.price < paid.price ? 'outline' : 'primary', arrow: true, run: () => choose(p) };
        }
    }
}

// ── Purchase ──
const preview = ref(null);
const agree = ref(false);
const purchasing = ref(false);
async function openPurchase(p) {
    purchase.value = p;
    agree.value = false;
    preview.value = null;
    preview.value = await api.get(`/billing/preview/${p.id}`).catch(() => ({ credit: 0, net: p.price, startsOn: null }));
}
async function confirmPurchase() {
    purchasing.value = true;
    try {
        const r = await api.post('/billing/subscribe', { planId: purchase.value.id });
        toast.success(r.message);
        purchase.value = null;
        load();
    } catch (e) {
        toast.error(e.message);
    } finally {
        purchasing.value = false;
    }
}

// ── Bank actions ──
async function makePrimary(b) {
    const ok = await confirmAction({ title: `Make ${b.bankName} ${b.last4} your primary bank?`, description: 'Your plan payments are taken from this account from now on.', confirmLabel: 'Make primary' });
    if (!ok) return;
    try {
        const r = await api.post(`/billing/bank/${b.id}/primary`);
        toast.success(r.message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
async function stopPayments() {
    const ok = await confirmAction({
        title: 'Stop future payments?',
        description: "No more payments will be taken from this bank account. Your current plan stays active until it expires, then you'll move to Limited Access.",
        confirmLabel: 'Stop payments',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        const r = await api.post(`/billing/bank/${primary.value.id}/stop`);
        toast.success(r.message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
async function continueLimited() {
    limitedOpen.value = false;
    try {
        const r = await api.post('/billing/limited');
        toast.success(r.message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
const retrying = ref(false);
async function retry() {
    retrying.value = true;
    try {
        const r = await api.post(`/billing/failures/${d.value.banner.failureLogId}/retry`);
        if (r.state === 'redirect' && r.url) return window.location.assign(r.url);
        toast.success(r.message);
        retryOpen.value = false;
        load();
    } catch (e) {
        toast.error(e.message);
    } finally {
        retrying.value = false;
    }
}

// ── Bank change history ──
const bankHistory = ref(null);
watch(historyOpen, async (v) => v && !bankHistory.value && (bankHistory.value = (await api.get('/billing/bank/history').catch(() => ({ data: [] }))).data));
const historyList = useLocalList(() => bankHistory.value, { sort: '-date', sortValues: { date: (h) => h.date, status: (h) => h.status }, loading: () => !bankHistory.value });

// ── Billing history tables ──
const tab = ref('payments');
const payments = useLocalList(() => d.value?.payments, {
    sort: '-date',
    sortValues: { plan: (r) => r.planName, date: (r) => r.date, amount: (r) => r.amount },
    search: (r) => `${r.planName} ${r.status} ${r.reason ?? ''}`,
    loading: () => loading.value,
});
const periods = useLocalList(() => d.value?.history, {
    sort: '-start',
    sortValues: { plan: (r) => r.badge.label, price: (r) => r.price, start: (r) => r.startDate ?? '', expires: (r) => r.expiresAt ?? '' },
    loading: () => loading.value,
});
const PAYMENT_COLS = [
    { key: 'plan', label: 'Plan', sortKey: 'plan', primary: true },
    { key: 'date', label: 'Date', sortKey: 'date' },
    { key: 'amount', label: 'Amount', align: 'right', sortKey: 'amount' },
    { key: 'status', label: 'Status' },
];
const PERIOD_COLS = [
    { key: 'plan', label: 'Plan', sortKey: 'plan', primary: true },
    { key: 'money', label: 'Price / paid', align: 'right', sortKey: 'price' },
    { key: 'status', label: 'Status' },
    { key: 'active', label: 'Plan status', hideOnMobile: true },
    { key: 'bank', label: 'Bank', hideOnMobile: true },
    { key: 'start', label: 'Started', sortKey: 'start' },
    { key: 'expires', label: 'Expires', sortKey: 'expires' },
];
const failTone = (s) => (s === 'Resolved' ? 'neutral' : s === 'Retried' ? 'info' : 'danger');
const renewLabel = (c) => (c.expired ? 'Expired' : c.futurePaymentsStopped || c.price <= 0 || c.isAdminAssigned ? 'Ends' : 'Renews');
</script>

<template>
    <div class="space-y-8">
        <PageHeader title="Subscription &amp; billing" :description="studioAdmin ? null : 'Choose a plan and manage your ACH bank payments in one place.'" />

        <div v-if="studioAdmin" class="card">
            <EmptyState :icon="CreditCard" title="Not available for Studio Admin" body="This section is not available for Studio Admin. You can use Dashboard, Walk In and Appointments." />
        </div>

        <template v-else>
            <Alert v-if="error" tone="danger" title="Couldn't load your subscription">
                Please try again.
                <template #action><Button size="sm" variant="outline" @click="load">Retry</Button></template>
            </Alert>

            <Alert v-if="d && !d.stripe.configured" tone="warning" title="Bank payments are temporarily unavailable">
                Stripe isn't configured on this server, so subscribing and linking a bank are disabled. Your current plan is not affected.
            </Alert>

            <!-- Status banner -->
            <template v-if="d?.banner">
                <Alert v-if="d.banner.kind === 'failed'" tone="danger" title="Payment failed">
                    {{ d.banner.reason ? `Reason: ${d.banner.reason}. ` : '' }}{{ d.banner.attempt <= 1 ? 'Initial charge failed.' : `Retry attempt ${d.banner.attempt - 1} of 2 failed.` }}
                    {{ d.banner.attemptsLeft }} retry attempt{{ d.banner.attemptsLeft === 1 ? '' : 's' }} remaining.<template v-if="d.banner.expired"> The retry window has closed — contact support or choose a plan again.</template>
                    <template v-if="!d.banner.expired" #action><Button size="sm" variant="danger" @click="retryOpen = true"><RefreshCw /> Retry payment</Button></template>
                </Alert>
                <Alert v-else-if="d.banner.kind === 'max_attempts' || d.banner.kind === 'stopped'" tone="danger" :title="d.banner.kind === 'max_attempts' ? 'Maximum retry attempts reached' : 'Payment could not be collected'">
                    {{ d.banner.kind === 'max_attempts' ? 'Your services have been stopped after 2 failed retries.' : `${d.banner.reason ?? 'Your bank rejected the payment'} — this can't be retried.` }} You can subscribe again or update your bank details. Need help? Contact support.
                </Alert>
                <Alert v-else-if="d.banner.kind === 'verification'" tone="warning" title="Verify your bank account">
                    Stripe sent two small deposits to your bank. Enter them to start your {{ d.banner.planName }} plan — we'll update this page automatically.
                    <template #action>
                        <Button v-if="d.banner.verificationUrl" size="sm" variant="outline" :href="d.banner.verificationUrl" target="_blank" rel="noreferrer">Verify bank <ExternalLink /></Button>
                        <Button v-else size="sm" variant="ghost" @click="load"><RefreshCw /> Check again</Button>
                    </template>
                </Alert>
                <Alert v-else-if="d.banner.kind === 'retrying'" tone="info" title="Payment retry in progress">Your {{ d.banner.planName }} payment retry was submitted. ACH payments take 6–7 business days to settle.</Alert>
                <Alert v-else-if="d.banner.kind === 'processing'" tone="info" title="Payment processing">
                    Your {{ d.banner.planName }} payment is being processed. ACH debits take 3–5 business days; your plan benefits stay active meanwhile.
                </Alert>
                <Alert v-else-if="d.banner.kind === 'active'" tone="success" title="Your subscription is active.">Your {{ d.banner.planName }} plan is in good standing.</Alert>
            </template>

            <!-- Current plan + bank -->
            <div class="grid gap-4 lg:grid-cols-5">
                <Card class="relative overflow-hidden lg:col-span-3">
                    <div class="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-gradient-to-br from-primary/10 to-accent/10 blur-2xl" />
                    <CardHeader title="Current plan" />
                    <CardBody class="relative">
                        <div v-if="loading" class="space-y-3">
                            <Skeleton class="h-7 w-40" />
                            <Skeleton class="h-4 w-64" />
                            <Skeleton class="h-16 w-full" />
                        </div>
                        <EmptyState v-else-if="!cur" :icon="CreditCard" class="py-6" title="No plan" body="Choose a plan below to unlock your studio tools." />
                        <div v-else class="space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-2xl font-semibold tracking-tight">{{ cur.badge.label }}</h3>
                                <SubscriptionPill :pill="cur.pill" />
                                <Badge v-if="cur.isAdminAssigned" tone="neutral">Assigned by TattooMe</Badge>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="card/60 px-3 py-2.5">
                                    <p class="text-xs text-muted-foreground">Price</p>
                                    <p class="tabular mt-0.5 font-semibold">{{ cur.price > 0 ? `${perMonth(cur.price)}/mo` : 'Free' }}</p>
                                </div>
                                <div class="card/60 px-3 py-2.5">
                                    <p class="text-xs text-muted-foreground">Started</p>
                                    <p class="tabular mt-0.5 font-semibold">{{ fmtDate(cur.startDate) }}</p>
                                </div>
                                <div class="card/60 px-3 py-2.5">
                                    <p class="text-xs text-muted-foreground">{{ renewLabel(cur) }}</p>
                                    <p :class="['tabular mt-0.5 font-semibold', cur.expired && 'text-danger']">{{ fmtDate(cur.expiresAt) }}</p>
                                </div>
                            </div>
                            <div v-if="d.nextCharge" class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border bg-muted/40 px-3.5 py-3 text-[13px]">
                                <CalendarClock class="size-4 text-muted-foreground" />
                                <span>Next charge <strong class="tabular">{{ money(d.nextCharge.net) }}</strong> on <strong>{{ fmtDate(d.nextCharge.date) }}</strong></span>
                                <Badge v-if="d.nextCharge.credit > 0" tone="success">−{{ money(d.nextCharge.credit) }} referral credit</Badge>
                            </div>
                            <p v-if="cur.tierState === 'tier_l'" class="text-[13px] text-muted-foreground">Limited Access renews monthly for free. Upgrade to unlock payments, customers, expenses, referrals, banners, travel and more.</p>
                        </div>
                    </CardBody>
                </Card>

                <Card id="bank" class="lg:col-span-2">
                    <CardHeader title="Bank account (ACH)" description="Your plan is charged monthly by bank debit.">
                        <template v-if="primary" #actions>
                            <RowMenu label="Manage bank account">
                                <template #trigger><Button variant="ghost" size="icon-sm" aria-label="Manage bank account"><MoreHorizontal /></Button></template>
                                <MenuItem :icon="Pencil" @select="openLink('edit', primary)">Edit details</MenuItem>
                                <MenuItem :icon="Landmark" @select="openLink('relink', primary)">Link a new bank</MenuItem>
                                <MenuItem v-for="b in d.banks.slice(1)" :key="b.id" :icon="Star" @select="makePrimary(b)">Make {{ b.bankName }} {{ b.last4 }} primary</MenuItem>
                                <MenuSeparator />
                                <MenuItem :icon="CircleSlash" tone="danger" :disabled="!d.activePaid || d.activePaid.futurePaymentsStopped" @select="stopPayments">Stop future payments</MenuItem>
                            </RowMenu>
                        </template>
                    </CardHeader>
                    <CardBody>
                        <Skeleton v-if="loading" class="h-36 w-full rounded-xl" />
                        <div v-else-if="primary" class="space-y-3">
                            <BankAccountCard :bank="primary" />
                            <Alert v-if="d.activePaid?.futurePaymentsStopped" tone="warning" title="Future payments stopped">Your plan stays active until {{ fmtDate(d.activePaid.expiresAt) }} and won't renew.</Alert>
                            <button type="button" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-primary hover:underline" @click="historyOpen = true"><History class="size-3.5" /> Bank change history</button>
                        </div>
                        <EmptyState v-else :icon="Landmark" class="py-8" title="No bank account yet" body="Link a US checking account to subscribe. It's verified instantly by logging in to your bank.">
                            <template #action>
                                <Button :disabled="!d?.stripe.configured" @click="openLink('link')"><Plus /> Link bank account</Button>
                            </template>
                        </EmptyState>
                    </CardBody>
                </Card>
            </div>

            <!-- Plans -->
            <section class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight">Plans</h2>
                        <p class="text-sm text-muted-foreground">No proration: a new plan starts today for a full month. Billed monthly by ACH.</p>
                    </div>
                    <Badge v-if="d && d.availableCredit > 0" tone="success" class="py-1"><Gift class="size-3.5" /> {{ money(d.availableCredit) }} referral credit on your next charge</Badge>
                </div>
                <PricingGrid :plans="d?.plans ?? []" :sections="d?.sections ?? []" :current-id="currentId" :loading="loading">
                    <template #action="{ plan }">
                        <template v-for="a in [actionFor(plan)]" :key="a.label">
                            <Button class="w-full" :variant="a.variant" :disabled="a.disabled" @click="a.run?.()">{{ a.label }} <ArrowRight v-if="a.arrow" /></Button>
                        </template>
                    </template>
                </PricingGrid>
            </section>

            <!-- Matrix -->
            <section id="compare" class="space-y-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">Compare all features</h2>
                    <p class="text-sm text-muted-foreground">Everything included in each plan.</p>
                </div>
                <FeatureMatrix :plans="d?.plans ?? []" :sections="d?.sections ?? []" :current-id="d?.activePaid?.planId ?? d?.current?.planId ?? null" :loading="loading" footnote="* Elite Plan can only start after your 3rd month." />
            </section>

            <!-- History -->
            <section class="space-y-4">
                <h2 class="text-lg font-semibold tracking-tight">Billing history</h2>
                <Tabs
                    v-model="tab"
                    :tabs="[
                        { value: 'payments', label: 'Payments', count: d?.payments.length },
                        { value: 'periods', label: 'Subscription periods', count: d?.history.length },
                    ]"
                >
                    <template #payments>
                        <ListToolbar><SearchBox v-model="payments.state.q" placeholder="Search plan or status" /></ListToolbar>
                        <DataTable :list="payments" :columns="PAYMENT_COLS" row-key="id">
                            <template #cell-plan="{ row }"><span class="font-medium">{{ row.planName }}</span></template>
                            <template #cell-date="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDateTime(row.date) }}</span></template>
                            <template #cell-amount="{ row }">{{ money(row.amount) }}</template>
                            <template #cell-status="{ row }">
                                <Badge v-if="row.kind === 'success'" tone="success" dot>Paid</Badge>
                                <div v-else class="space-y-0.5">
                                    <Badge :tone="failTone(row.status)" dot>{{ row.status === 'Pending' ? 'Failed' : row.status }}</Badge>
                                    <p v-if="row.reason" class="text-xs text-muted-foreground">{{ row.reason }}</p>
                                </div>
                            </template>
                            <template #empty><EmptyState :icon="Receipt" title="No billing activity yet" body="Payments and plan periods will show up here." /></template>
                        </DataTable>
                    </template>
                    <template #periods>
                        <DataTable :list="periods" :columns="PERIOD_COLS">
                            <template #cell-plan="{ row }"><Badge :tone="row.badge.tone">{{ row.badge.label }}</Badge></template>
                            <template #cell-money="{ row }">
                                <span>{{ money(row.price) }}</span>
                                <span class="block text-xs text-muted-foreground">paid {{ money(row.amountPaid) }}</span>
                            </template>
                            <template #cell-status="{ row }">
                                <SubscriptionPill :pill="row.pill" />
                                <p v-if="row.failureReason" class="mt-0.5 text-xs text-danger">{{ row.failureReason }}</p>
                            </template>
                            <template #cell-active="{ row }"><Badge :tone="row.isPlanActive ? 'success' : 'neutral'">{{ row.isPlanActive ? 'Active' : 'Inactive' }}</Badge></template>
                            <template #cell-bank="{ row }"><span class="text-muted-foreground">{{ row.bank ? `${row.bank.name ?? 'Bank'} ${row.bank.last4 ?? ''}` : 'Not applicable' }}</span></template>
                            <template #cell-start="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ fmtDate(row.startDate) }}</span></template>
                            <template #cell-expires="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ fmtDate(row.expiresAt) }}</span></template>
                            <template #empty><EmptyState :icon="Receipt" title="No billing activity yet" body="Payments and plan periods will show up here." /></template>
                        </DataTable>
                    </template>
                </Tabs>
            </section>
        </template>
    </div>

    <!-- Purchase -->
    <Modal
        :open="Boolean(purchase)"
        :title="purchase ? (d?.activePaid ? `Switch to ${purchase.name}?` : `Subscribe to ${purchase.name}`) : ''"
        :description="d?.activePaid ? 'Your new plan starts today. There\'s no proration or credit for the days left on your current plan.' : 'Your plan starts today and renews monthly.'"
        @update:open="(v) => !v && !purchasing && (purchase = null)"
    >
        <div v-if="purchase" class="space-y-4">
            <div v-if="d.activePaid" class="grid grid-cols-2 gap-2 text-sm">
                <div class="rounded-xl border p-3">
                    <p class="text-xs text-muted-foreground">Current plan</p>
                    <p class="font-semibold">{{ d.activePaid.planName }}</p>
                    <p class="tabular text-xs text-muted-foreground">Cycle ends {{ fmtDate(d.activePaid.expiresAt) }}</p>
                </div>
                <div class="rounded-xl border border-primary/40 bg-primary-soft/40 p-3">
                    <p class="text-xs text-muted-foreground">New plan</p>
                    <p class="font-semibold">{{ purchase.name }}</p>
                    <p class="tabular text-xs text-muted-foreground">Starts today</p>
                </div>
            </div>
            <dl class="divide-y rounded-xl border text-sm">
                <div class="flex items-center justify-between gap-3 px-3.5 py-2.5"><dt class="text-muted-foreground">Plan</dt><dd class="text-right">{{ purchase.name }} · {{ perMonth(purchase.price) }}/mo</dd></div>
                <div class="flex items-center justify-between gap-3 px-3.5 py-2.5">
                    <dt class="text-muted-foreground">Starts on</dt>
                    <dd class="text-right"><Skeleton v-if="!preview" class="h-4 w-20" /><template v-else>{{ fmtDate(preview.startsOn) }}</template></dd>
                </div>
                <div v-if="preview?.credit > 0" class="flex items-center justify-between gap-3 px-3.5 py-2.5"><dt class="text-muted-foreground">Referral credit</dt><dd class="text-right text-success">−{{ money(preview.credit) }}</dd></div>
                <div class="flex items-center justify-between gap-3 px-3.5 py-2.5">
                    <dt class="text-muted-foreground">Charged today</dt>
                    <dd class="text-right"><Skeleton v-if="!preview" class="h-4 w-20" /><strong v-else class="tabular">{{ money(preview.net ?? purchase.price) }}</strong></dd>
                </div>
            </dl>
            <BankAccountCard v-if="primary" :bank="primary" compact />
            <Alert v-if="d.activePaid" tone="warning">Your {{ d.activePaid.planName }} plan stays active until this payment clears, then it's replaced by {{ purchase.name }}.</Alert>
            <label class="flex cursor-pointer items-start gap-2.5 text-[13px] text-muted-foreground">
                <input v-model="agree" type="checkbox" class="mt-0.5 size-4 accent-[var(--primary)]" />
                <span>I authorize TattooMe to debit this bank account {{ money(purchase.price) }} today and monthly until I stop future payments. ACH payments take 3–5 business days to settle.</span>
            </label>
        </div>
        <template #footer>
            <Button variant="outline" :disabled="purchasing" @click="purchase = null">Cancel</Button>
            <Button :loading="purchasing" loading-text="Submitting payment" :disabled="!agree || !d?.stripe.configured" @click="confirmPurchase">{{ d?.activePaid ? 'Confirm plan change' : 'Confirm & subscribe' }}</Button>
        </template>
    </Modal>

    <LinkBankModal
        v-if="d"
        v-model:open="bankModal.open"
        :mode="bankModal.mode"
        :bank="bankModal.bank"
        :default-name="auth.user?.name ?? ''"
        :stripe-ready="d.stripe.configured && Boolean(d.stripe.publishableKey)"
        @saved="linked"
        @relink="openLink('relink', primary)"
    />

    <Modal
        v-model:open="limitedOpen"
        title="Switch to Limited Access?"
        description="Limited Access is free. Your profile stays searchable and you keep quotes, walk-ins, appointments and profile updates. Payments, customers, expenses, referrals, banners, carousel, travel, social posting and comments are locked until you upgrade."
    >
        <template #footer>
            <Button variant="outline" @click="limitedOpen = false">Cancel</Button>
            <Button @click="continueLimited">Continue with Limited Access</Button>
        </template>
    </Modal>

    <Modal v-if="d?.banner?.kind === 'failed'" v-model:open="retryOpen" title="Confirm payment retry" description="This amount will be charged to your registered bank account.">
        <dl class="divide-y rounded-xl border text-sm">
            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5"><dt class="text-muted-foreground">Plan</dt><dd class="text-right">{{ d.banner.planName }}</dd></div>
            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5"><dt class="text-muted-foreground">Amount</dt><dd class="text-right"><strong class="tabular">{{ money(d.banner.amount) }}</strong></dd></div>
            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5"><dt class="text-muted-foreground">Failure reason</dt><dd class="text-right">{{ d.banner.reason ?? '—' }}</dd></div>
            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5"><dt class="text-muted-foreground">Attempts left</dt><dd class="text-right">{{ d.banner.attemptsLeft }}</dd></div>
        </dl>
        <template #footer>
            <Button variant="outline" :disabled="retrying" @click="retryOpen = false">Cancel</Button>
            <Button :loading="retrying" loading-text="Submitting" @click="retry">Confirm &amp; retry payment</Button>
        </template>
    </Modal>

    <Modal :open="trialOpen" title="Your free trial has ended" description="Your 2-month full-access trial is over." @update:open="(v) => !v && closeTrial()">
        <div class="space-y-3 text-sm">
            <Alert tone="info" title="Not ready to subscribe yet?">You can continue with Limited Access. Your profile remains searchable and you keep quote requests, walk-ins, appointments and basic profile updates.</Alert>
            <Alert tone="warning">Some business tools, profile enhancements, direct contact information and promotional features are no longer available.</Alert>
        </div>
        <template #footer>
            <Button variant="outline" @click="closeTrial">Continue with Limited Access</Button>
            <Button @click="comparePlans">Compare plans</Button>
        </template>
    </Modal>

    <Modal v-model:open="historyOpen" title="Bank change history" description="Every time your payment bank was replaced." class="sm:max-w-2xl">
        <DataTable :list="historyList" :columns="[{ key: 'change', label: 'Change', primary: true }, { key: 'date', label: 'Date', sortKey: 'date' }, { key: 'status', label: 'Status', sortKey: 'status' }]">
            <template #cell-change="{ row: h }">
                <span class="whitespace-normal">
                    <span class="text-muted-foreground">{{ h.from.bankName ?? 'Bank' }} {{ h.from.last4 }}</span> <ArrowRight class="inline size-3.5" /> <span class="font-medium">{{ h.to.bankName ?? 'Bank' }} {{ h.to.last4 }}</span>
                </span>
            </template>
            <template #cell-date="{ row: h }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDateTime(h.date) }}</span></template>
            <template #cell-status="{ row: h }">
                <Badge :tone="h.status === 'SUCCEEDED' ? 'success' : h.status === 'FAILED' ? 'danger' : 'warning'">{{ h.status === 'SUCCEEDED' ? 'Verified' : h.status.toLowerCase() }}</Badge>
            </template>
            <template #empty><EmptyState :icon="History" title="No bank changes yet" /></template>
        </DataTable>
    </Modal>
</template>
