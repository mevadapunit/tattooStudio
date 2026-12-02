<script setup>
import { computed, ref } from 'vue';
import { AlertTriangle, CreditCard, Landmark, Receipt } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate, fmtDateTime } from '@/lib/format';
import { money } from '@/lib/utils';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Alert from '@/components/ui/Alert.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Tabs from '@/components/ui/Tabs.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import AuditLog from '@/components/billing/AuditLog.vue';
import BankAccountCard from '@/components/billing/BankAccountCard.vue';
import ManageSubscriptionSheet from '@/components/billing/ManageSubscriptionSheet.vue';
import SubscriptionPill from '@/components/billing/SubscriptionPill.vue';
import { FAILURE_TONE, perMonth } from '@/components/billing/billing';
import { useLocalList } from '@/components/billing/localList';

/** Admin › Subscriptions › one artist (admin.artist-subscriptions.show) with history, payments, failures and bank. */
const props = defineProps({ id: { type: String, required: true } });
const artistId = computed(() => Number(props.id));
const req = useRequest(() => api.get(`/billing/admin/artists/${artistId.value}`), { deps: () => artistId.value });
const d = computed(() => req.data.value);
const manage = ref(false);
const tab = ref('history');

const historyColumns = [
    { key: 'plan', label: 'Plan', sortKey: 'plan', primary: true },
    { key: 'status', label: 'Status' },
    { key: 'money', label: 'Price / paid', sortKey: 'price' },
    { key: 'startDate', label: 'Started', sortKey: 'start' },
    { key: 'expiresAt', label: 'Expires', sortKey: 'expires' },
    { key: 'bank', label: 'Bank', hideOnMobile: true },
    { key: 'createdAt', label: 'Created', sortKey: 'created', hideOnMobile: true },
];
const paymentColumns = [
    { key: 'planName', label: 'Plan', sortKey: 'plan', primary: true },
    { key: 'date', label: 'Date', sortKey: 'date' },
    { key: 'amount', label: 'Amount', align: 'right', sortKey: 'amount' },
    { key: 'paymentIntentId', label: 'Payment intent', hideOnMobile: true },
];
const failureColumns = [
    { key: 'planName', label: 'Plan', sortKey: 'plan', primary: true },
    { key: 'date', label: 'Date', sortKey: 'date' },
    { key: 'amount', label: 'Amount', align: 'right', sortKey: 'amount' },
    { key: 'reason', label: 'Reason' },
    { key: 'attempt', label: 'Attempt', sortKey: 'attempt', hideOnMobile: true },
    { key: 'status', label: 'Status', sortKey: 'status' },
];
const loading = () => req.loading.value && !d.value;
const history = useLocalList(() => d.value?.history, { sort: '-start', loading, sortValues: { plan: (h) => h.badge.label, price: (h) => h.price, start: (h) => h.startDate ?? '', expires: (h) => h.expiresAt ?? '', created: (h) => h.createdAt } });
const payments = useLocalList(() => d.value?.payments, { sort: '-date', loading, search: (p) => `${p.planName} ${p.paymentIntentId ?? ''}`, sortValues: { plan: (p) => p.planName, date: (p) => p.date, amount: (p) => p.amount } });
const failures = useLocalList(() => d.value?.failures, {
    sort: '-date',
    loading,
    search: (f) => `${f.planName} ${f.code ?? ''} ${f.reason ?? ''} ${f.status}`,
    sortValues: { plan: (f) => f.planName, date: (f) => f.date, amount: (f) => f.amount, attempt: (f) => f.attempt, status: (f) => f.status },
});
</script>

<template>
    <PageHeader :back="{ to: '/admin/subscriptions', label: 'Subscriptions' }" :title="d?.artist.name ?? 'Subscription'" :description="d ? `@${d.artist.username} · ${d.artist.email}` : null">
        <template v-if="d?.current" #meta><SubscriptionPill :pill="d.current.pill" /></template>
        <template #actions>
            <Button variant="outline" size="sm" :to="`/admin/artists/${artistId}`">Artist profile</Button>
            <Button size="sm" :disabled="!d" @click="manage = true">Manage subscription</Button>
        </template>
    </PageHeader>

    <Alert v-if="req.error.value" tone="danger">Couldn't load this artist's subscription.</Alert>
    <template v-else>
        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader title="Current plan" />
                <CardBody>
                    <Skeleton v-if="req.loading.value && !d" class="h-24 w-full" />
                    <EmptyState v-else-if="!d?.current" :icon="CreditCard" class="!py-6" title="No active plan">
                        <template #action><Button @click="manage = true">Assign a plan</Button></template>
                    </EmptyState>
                    <div v-else class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-2xl font-semibold tracking-tight">{{ d.current.badge.label }}</span>
                            <Badge v-if="d.current.isAdminAssigned">Manually assigned</Badge>
                            <Badge v-if="d.current.futurePaymentsStopped" tone="warning">Future payments stopped</Badge>
                        </div>
                        <DescriptionList
                            :columns="3"
                            :items="[
                                { label: 'Price', value: d.current.price > 0 ? `${perMonth(d.current.price)}/mo` : 'Free' },
                                { label: 'Started', value: fmtDate(d.current.startDate) },
                                { label: d.current.expired ? 'Expired' : 'Expires', value: fmtDate(d.current.expiresAt), tone: d.current.expired ? 'danger' : null },
                                { label: 'Amount paid', value: money(d.current.amountPaid ?? 0) },
                                { label: 'Status', value: d.current.status ?? '—' },
                                { label: 'Payment', value: d.current.paymentOption === 'ach' ? 'ACH bank debit' : d.current.isAdminAssigned ? 'No charge (admin)' : '—' },
                            ]"
                        />
                    </div>
                </CardBody>
            </Card>
            <Card>
                <CardHeader title="Artist" />
                <CardBody>
                    <Skeleton v-if="!d" class="h-32 w-full" />
                    <div v-else class="space-y-4">
                        <div class="flex items-center gap-3">
                            <UserAvatar :name="d.artist.name" :src="d.artist.avatarUrl" class="size-11" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ d.artist.name }}</p>
                                <p class="truncate text-xs text-muted-foreground">{{ d.artist.email }}</p>
                            </div>
                        </div>
                        <DescriptionList
                            :columns="1"
                            :items="[
                                { label: 'Joined', value: fmtDate(d.artist.joinedAt) },
                                { label: 'Sales rep', value: d.artist.salesRep ?? 'Admin' },
                                { label: 'Stripe customer', value: d.artist.stripeCustomerId ?? 'Not created' },
                            ]"
                        />
                    </div>
                </CardBody>
            </Card>
        </div>

        <div class="mt-6">
            <Tabs
                v-model="tab"
                :tabs="[
                    { value: 'history', label: 'Plan history', count: d?.history.length },
                    { value: 'payments', label: 'Payments', count: d?.payments.length },
                    { value: 'failures', label: 'Failures', count: d?.failures.length },
                    { value: 'bank', label: 'Bank' },
                    { value: 'audit', label: 'Audit log' },
                ]"
            >
                <template #history>
                    <DataTable :list="history" :columns="historyColumns">
                        <template #cell-plan="{ row }"><Badge :tone="row.badge.tone">{{ row.badge.label }}</Badge></template>
                        <template #cell-status="{ row }"><SubscriptionPill :pill="row.pill" /></template>
                        <template #cell-money="{ row }"><span class="tabular">{{ money(row.price) }} <span class="text-xs text-muted-foreground">/ {{ money(row.amountPaid) }}</span></span></template>
                        <template #cell-startDate="{ row }"><span class="tabular text-muted-foreground">{{ fmtDate(row.startDate) }}</span></template>
                        <template #cell-expiresAt="{ row }"><span class="tabular text-muted-foreground">{{ fmtDate(row.expiresAt) }}</span></template>
                        <template #cell-bank="{ row }"><span class="text-muted-foreground">{{ row.bank ? `${row.bank.name ?? 'Bank'} ${row.bank.last4 ?? ''}` : '—' }}</span></template>
                        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDateTime(row.createdAt) }}</span></template>
                        <template #empty><EmptyState :icon="Receipt" title="Nothing here yet" /></template>
                    </DataTable>
                </template>
                <template #payments>
                    <ListToolbar><SearchBox v-model="payments.state.q" placeholder="Search plan or payment intent" /></ListToolbar>
                    <DataTable :list="payments" :columns="paymentColumns">
                        <template #cell-planName="{ row }"><span class="font-medium">{{ row.planName }}</span></template>
                        <template #cell-date="{ row }"><span class="text-muted-foreground">{{ fmtDateTime(row.date) }}</span></template>
                        <template #cell-amount="{ row }">{{ money(row.amount) }}</template>
                        <template #cell-paymentIntentId="{ row }"><code class="text-xs text-muted-foreground">{{ row.paymentIntentId ?? '—' }}</code></template>
                        <template #empty><EmptyState :icon="Receipt" title="Nothing here yet" /></template>
                    </DataTable>
                </template>
                <template #failures>
                    <ListToolbar><SearchBox v-model="failures.state.q" placeholder="Search plan, code or reason" /></ListToolbar>
                    <DataTable :list="failures" :columns="failureColumns">
                        <template #cell-planName="{ row }"><span class="font-medium">{{ row.planName }}</span></template>
                        <template #cell-date="{ row }"><span class="text-muted-foreground">{{ fmtDateTime(row.date) }}</span></template>
                        <template #cell-amount="{ row }">{{ money(row.amount) }}</template>
                        <template #cell-reason="{ row }">
                            <span class="block max-w-72 whitespace-normal"><span class="font-medium">{{ row.code }}</span> <span class="text-muted-foreground">{{ row.reason }}</span></span>
                        </template>
                        <template #cell-attempt="{ row }"><span class="tabular">{{ row.attempt }} / 3</span></template>
                        <template #cell-status="{ row }"><Badge :tone="FAILURE_TONE[row.status] ?? 'neutral'" dot>{{ row.status }}</Badge></template>
                        <template #empty><EmptyState :icon="AlertTriangle" title="Nothing here yet" /></template>
                    </DataTable>
                </template>
                <template #bank>
                    <Skeleton v-if="!d" class="h-36 w-full" />
                    <div v-else-if="d.banks.length" class="grid gap-3 lg:grid-cols-2">
                        <BankAccountCard v-for="b in d.banks" :key="b.id" :bank="b" />
                    </div>
                    <div v-else class="card"><EmptyState :icon="Landmark" title="No bank account on file" /></div>
                </template>
                <template #audit><AuditLog :artist-id="artistId" /></template>
            </Tabs>
        </div>
    </template>

    <ManageSubscriptionSheet :artist-id="manage ? artistId : null" @close="manage = false" @saved="req.reload()" />
</template>
