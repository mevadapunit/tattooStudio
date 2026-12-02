<script setup>
import { computed, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { CalendarDays, DollarSign, Mail, MailPlus, MessageSquareQuote, Pencil, Phone, Receipt, Trash2, UserX, Users } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtAgo, fmtDate, fmtSmart } from '@/lib/format';
import { money, num } from '@/lib/utils';
import { phoneHref, SEX } from '@/lib/customers';
import { useLocalList } from '@/lib/customers/localList';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import CustomerJourney from '@/components/customers/CustomerJourney.vue';
import CustomerSheet from '@/components/customers/CustomerSheet.vue';
import { deleteCustomer, inviteCustomer } from '@/components/customers/actions';

/** Admin › Customer detail (tattoome-next CustomerDetail). */
const props = defineProps({ id: { type: [String, Number], required: true } });
const router = useRouter();
const base = '/admin/customers';
const back = { to: base, label: 'Customers' };

const q = useRequest(() => api.get(`/admin/customers/${props.id}`), { deps: () => props.id });
const c = computed(() => q.data.value);
const notFound = computed(() => q.error.value?.status === 404);

const editOpen = ref(false);
const inviting = ref(false);

const payments = useLocalList(() => `/admin/customers/${props.id}/payments`, { sort: '-date', pageSize: 10 });
const totals = computed(() => payments.extra.totals);
const paymentColumns = [
    { key: 'design', label: 'Design', sortKey: 'design', primary: true },
    { key: 'date', label: 'Date', sortKey: 'date' },
    { key: 'artist', label: 'Artist', hideOnMobile: true },
    { key: 'methods', label: 'Methods', hideOnMobile: true },
    { key: 'price', label: 'Price', sortKey: 'price', align: 'right', hideOnMobile: true },
    { key: 'paid', label: 'Paid', sortKey: 'paid', align: 'right' },
    { key: 'due', label: 'Due', sortKey: 'due', align: 'right' },
];
const paymentSummary = computed(() => {
    const t = totals.value;
    if (!t) return null;
    return `${num(t.count)} payment${t.count === 1 ? '' : 's'} · ${money(t.collected)} collected${t.tips ? ` · ${money(t.tips)} tips` : ''}${t.due ? ` · ${money(t.due)} due` : ''}`;
});

const address = computed(() => {
    const x = c.value;
    return x ? [x.address, [x.city, x.state].filter(Boolean).join(', '), x.zipcode].filter(Boolean).join(' · ') : '';
});
const details = computed(() => {
    const x = c.value;
    if (!x) return [];
    const creator = x.createdBy
        ? `${x.createdBy.name}${x.createdBy.role === 'SALES' ? ' (sales)' : x.createdBy.role === 'ARTIST' ? ' (artist)' : ''}`
        : x.isWalkIn
          ? 'Admin'
          : 'Self sign-up';
    return [
        { label: 'Address', value: address.value || null, full: true },
        { label: 'Date of birth', value: x.dob ? fmtDate(x.dob) : null },
        { label: 'Sex', value: x.sex ? (SEX[x.sex] ?? x.sex) : null },
        { label: 'Heard about us', value: x.leadSource },
        { label: 'Created by', value: creator },
        { label: 'Joined', value: fmtDate(x.createdAt) },
        { label: 'Last sign-in', value: x.lastLoginAt ? fmtAgo(x.lastLoginAt) : 'Never' },
        ...(x.note ? [{ label: 'Note', value: x.note, full: true }] : []),
    ];
});

async function invite() {
    inviting.value = true;
    try {
        await inviteCustomer(c.value);
    } finally {
        inviting.value = false;
    }
}
async function remove() {
    if (await deleteCustomer(c.value)) router.push(base);
}
const apptWhen = (a) => (a.startAt ? fmtSmart(a.startAt) : a.date ? fmtDate(a.date) : fmtDate(a.createdAt));
</script>

<template>
    <div v-if="q.error.value && !c">
        <PageHeader title="Customer" :back="back" />
        <Card>
            <EmptyState
                :icon="UserX"
                :title="notFound ? 'Customer not found' : 'Couldn\'t load this customer'"
                :body="notFound ? 'They may have been deleted, or they\'re outside your accounts.' : 'Please try again.'"
            >
                <template #action><Button variant="outline" size="sm" :to="base">Back to customers</Button></template>
            </EmptyState>
        </Card>
    </div>

    <div v-else>
        <PageHeader :title="c?.name ?? 'Customer'" :back="back">
            <template v-if="c?.isWalkIn" #meta><Badge tone="success" class="shrink-0">Walk-in</Badge></template>
        </PageHeader>

        <!-- Header card -->
        <Card class="mb-6 animate-rise">
            <CardBody class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <UserAvatar v-if="c" :name="c.name" :src="c.avatarUrl" class="size-16" />
                <Skeleton v-else class="size-16 rounded-full" />
                <div class="min-w-0 flex-1 space-y-1.5">
                    <template v-if="c">
                        <p class="text-lg font-semibold">{{ c.name }}</p>
                        <div class="flex flex-col gap-1 text-sm text-muted-foreground sm:flex-row sm:flex-wrap sm:gap-x-4">
                            <a :href="`mailto:${c.email}`" class="inline-flex min-w-0 items-center gap-1.5 hover:text-foreground">
                                <Mail class="size-4 shrink-0" /> <span class="break-all">{{ c.email }}</span>
                            </a>
                            <a v-if="c.phone" :href="phoneHref(c.phone)" class="tabular inline-flex items-center gap-1.5 hover:text-foreground"><Phone class="size-4" /> {{ c.phoneFormatted }}</a>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <Badge :tone="c.emailVerified ? 'success' : 'warning'" dot>{{ c.emailVerified ? 'Can sign in' : 'Invite pending' }}</Badge>
                            <Badge>@{{ c.username }}</Badge>
                        </div>
                    </template>
                    <template v-else>
                        <Skeleton class="h-5 w-40" />
                        <Skeleton class="h-4 w-64" />
                    </template>
                </div>
                <div v-if="c" class="flex flex-wrap gap-2">
                    <Button variant="outline" @click="editOpen = true"><Pencil /> Edit</Button>
                    <Button variant="outline" :loading="inviting" loading-text="Sending" @click="invite"><MailPlus /> {{ c.emailVerified ? 'Send password link' : 'Resend invite' }}</Button>
                    <Button variant="ghost" class="text-danger" @click="remove"><Trash2 /> Delete</Button>
                </div>
            </CardBody>
        </Card>

        <!-- KPIs -->
        <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Quotes" :value="num(c?.stats.quotes)" :icon="MessageSquareQuote" :loading="!c" :style="{ '--i': 0 }" />
            <StatCard label="Appointments" :value="num(c?.stats.appointments)" :icon="CalendarDays" :loading="!c" :style="{ '--i': 1 }" />
            <StatCard label="Payments" :value="num(c?.stats.payments)" :icon="Receipt" :loading="!c" :style="{ '--i': 2 }" />
            <StatCard label="Total paid" :value="money(c?.stats.totalPaid)" :icon="DollarSign" :loading="!c" :style="{ '--i': 3 }" />
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-6">
                <Card>
                    <CardHeader title="Details" />
                    <CardBody>
                        <DescriptionList v-if="c" :items="details" />
                        <div v-else class="grid gap-4 sm:grid-cols-2">
                            <div v-for="i in 6" :key="i" class="space-y-1.5">
                                <Skeleton class="h-3 w-20" />
                                <Skeleton class="h-4 w-32" />
                            </div>
                        </div>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader title="Recent appointments" />
                    <CardBody v-if="!c" class="space-y-3">
                        <Skeleton class="h-10" />
                        <Skeleton class="h-10" />
                    </CardBody>
                    <EmptyState v-else-if="!c.recentAppointments.length" :icon="CalendarDays" title="No appointments yet" />
                    <ul v-else class="divide-y">
                        <li v-for="(a, i) in c.recentAppointments" :key="a.id" class="stagger" :style="{ '--i': i }">
                            <RouterLink :to="`/admin/appointments/${a.id}`" class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-muted/50">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ a.designName || `Appointment #${a.identifier}` }}</p>
                                    <p class="truncate text-xs text-muted-foreground">{{ apptWhen(a) }}{{ a.artist ? ` · ${a.artist}` : '' }}</p>
                                </div>
                                <StatusBadge v-if="a.status" :status="a.status" />
                            </RouterLink>
                        </li>
                    </ul>
                </Card>

                <Card class="overflow-hidden">
                    <CardHeader title="Payment history" :description="paymentSummary" class="border-b-0!" />
                    <div class="[&_.card]:rounded-none [&_.card]:border-0 [&_.card]:border-t [&_.card]:shadow-none">
                        <DataTable :list="payments" :columns="paymentColumns" :row-to="(p) => `/admin/payments/${p.id}`">
                            <template #cell-design="{ row }">
                                <span class="block max-w-56 truncate font-medium">{{ [row.design, row.placement].filter(Boolean).join(' · ') || `Payment #${row.id}` }}</span>
                            </template>
                            <template #cell-date="{ row }"><span class="tabular text-muted-foreground">{{ row.date ? fmtDate(row.date) : '—' }}</span></template>
                            <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist?.name ?? '—' }}</span></template>
                            <template #cell-methods="{ row }"><span class="text-muted-foreground">{{ row.methods.join(', ') || '—' }}</span></template>
                            <template #cell-price="{ row }">{{ money(row.price) }}</template>
                            <template #cell-paid="{ row }"><span class="font-medium">{{ money(row.paid) }}</span></template>
                            <template #cell-due="{ row }"><span :class="row.due > 0 ? 'font-medium text-danger' : 'text-muted-foreground'">{{ money(row.due) }}</span></template>
                            <template #empty><EmptyState :icon="Receipt" title="No payments yet" /></template>
                        </DataTable>
                    </div>
                </Card>
            </div>

            <div class="space-y-6">
                <CustomerJourney :steps="c?.journey ?? null" panel="/admin" />
                <Card class="h-fit overflow-hidden">
                    <CardHeader title="Artists" description="Artists this customer is linked to." class="border-b-0!" />
                    <div v-if="!c" class="space-y-2 px-5 pb-5"><Skeleton class="h-10" /><Skeleton class="h-10" /></div>
                    <EmptyState v-else-if="!c.artists.length" :icon="Users" title="Not linked to any artist yet" />
                    <table v-else class="w-full text-[13px]">
                        <thead class="border-y bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                            <tr>
                                <th class="h-10 px-4 font-medium">Artist</th>
                                <th class="h-10 px-4 font-medium">Linked since</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="a in c.artists" :key="a.id" class="cursor-pointer border-b transition-colors last:border-0 hover:bg-muted/50" @click="router.push(`/admin/artists/${a.id}`)">
                                <td class="px-4 py-3">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-8 ring-0" />
                                        <span class="truncate font-medium">{{ a.name }}</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">{{ fmtDate(a.since) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </Card>
            </div>
        </div>

        <CustomerSheet v-model:open="editOpen" :customer="c" @saved="q.reload()" />
    </div>
</template>
