<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { BadgeDollarSign, Check, Gift, Inbox, Pencil, Plus, Send, Trash2, UserCheck, UserPlus, Users, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { money, num } from '@/lib/utils';
import { expiresLabel, REFERRAL_CREDIT, REFERRAL_STATUS_OPTIONS } from '@/lib/customers';
import { useList } from '@/composables/useList';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import Tabs from '@/components/ui/Tabs.vue';
import InstagramLink from './InstagramLink.vue';
import ReferralFormModal from './ReferralFormModal.vue';
import ReferralStatusBadge from './ReferralStatusBadge.vue';

/** Artist › Referrals: refer artists, track status and credit, answer referrals addressed to me. */
const route = useRoute();
const router = useRouter();

const list = useList('/referrals', { sort: '-createdAt', filters: { status: 'all', from: '', to: '' } });
const statsReq = useRequest(() => api.get('/referrals/stats'));
const stats = computed(() => statsReq.data.value);
const incoming = useRequest(() => api.get('/referrals/incoming'));
const range = computed({
    get: () => ({ from: list.state.filters.from || undefined, to: list.state.filters.to || undefined }),
    set: (v) => Object.assign(list.state.filters, { from: v?.from ?? '', to: v?.to ?? '' }),
});
function refresh() {
    list.reload();
    statsReq.reload();
}

const tab = ref(route.query.tab === 'incoming' ? 'incoming' : 'mine');
watch(tab, (v) => {
    const { tab: _t, ...rest } = route.query;
    router.replace({ query: v === 'incoming' ? { ...rest, tab: 'incoming' } : rest }).catch(() => {});
});

const formOpen = ref(false);
const editing = ref(null);
onMounted(() => {
    if (route.query.new === '1') {
        openAdd();
        const { new: _n, ...rest } = route.query;
        router.replace({ query: rest }).catch(() => {});
    }
});
function openAdd() {
    editing.value = null;
    formOpen.value = true;
}
function openEdit(r) {
    editing.value = r;
    formOpen.value = true;
}

const columns = [
    { key: 'name', label: 'Artist', sortKey: 'name', primary: true },
    { key: 'status', label: 'Status', sortKey: 'status' },
    { key: 'phoneFormatted', label: 'Phone', hideOnMobile: true },
    { key: 'instagram', label: 'Instagram', hideOnMobile: true },
    { key: 'credit', label: 'Credit', sortKey: 'credit', align: 'right' },
    { key: 'createdAt', label: 'Referred', sortKey: 'createdAt' },
];
const filtered = computed(() => Boolean(list.state.q || list.state.filters.status !== 'all' || list.state.filters.from));
function clearFilters() {
    list.state.q = '';
    Object.assign(list.state.filters, { status: 'all', from: '', to: '' });
}

async function remove(r) {
    const ok = await confirmAction({
        title: `Delete the referral for ${r.name}?`,
        description: 'Their invitation link will stop working. This can’t be undone.',
        confirmLabel: 'Delete referral',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        const res = await api.delete(`/referrals/${r.id}`);
        toast.success(res.message);
        refresh();
    } catch (e) {
        toast.error(e.message);
    }
}

async function resend(r) {
    const ok = await confirmAction({ title: `Resend the reminder to ${r.name}?`, description: `${r.email} gets another email with your referral link.`, confirmLabel: 'Send reminder' });
    if (!ok) return;
    try {
        const res = await api.post(`/referrals/${r.id}/resend`);
        toast.success(res.message);
        list.reload();
    } catch (e) {
        toast.error(e.message);
    }
}

const acting = ref(null);
async function answer(r, action) {
    const accept = action === 'accept';
    const ok = await confirmAction(
        accept
            ? { title: `Accept ${r.referredBy.name}’s referral?`, description: `${r.referredBy.name} gets credit for referring you to TattooMe.`, confirmLabel: 'Accept referral' }
            : { title: 'Reject this referral?', description: `${r.referredBy.name} won’t receive credit for referring you.`, confirmLabel: 'Reject referral', tone: 'danger' },
    );
    if (!ok) return;
    acting.value = `${r.id}:${action}`;
    try {
        const res = await api.post(`/referrals/incoming/${r.id}/${action}`);
        toast.success(res.message);
        incoming.reload();
        statsReq.reload();
    } catch (e) {
        toast.error(e.message);
        incoming.reload();
    } finally {
        acting.value = null;
    }
}
const incomingRows = computed(() => incoming.data.value ?? []);
</script>

<template>
    <PageHeader title="Referrals" description="Invite artists you know and earn credit toward your subscription.">
        <template #actions>
            <Button @click="openAdd"><Plus /> Add referral</Button>
        </template>
    </PageHeader>

    <!-- Hero (same copy as the Blade banner) -->
    <div class="relative animate-rise overflow-hidden rounded-2xl bg-ink p-5 text-ink-foreground sm:p-6">
        <div class="absolute -right-10 -top-10 size-44 rounded-full bg-primary/30 blur-3xl" aria-hidden="true" />
        <div class="absolute -bottom-16 right-24 size-40 rounded-full bg-accent/25 blur-3xl" aria-hidden="true" />
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/10"><Gift class="size-5" /></span>
            <div class="min-w-0 space-y-2">
                <h2 class="text-lg font-semibold tracking-tight">Refer &amp; Earn Rewards</h2>
                <p class="text-sm text-ink-foreground/80">
                    Earn <strong class="text-ink-foreground">${{ REFERRAL_CREDIT }}</strong> for every qualified* artist you refer who signs up as a paying member. Credit is applied every other
                    subscription period.
                </p>
                <span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-medium">Example: refer 10 qualified artists and get ${{ REFERRAL_CREDIT * 10 }} of credit</span>
                <div class="space-y-0.5 pt-1 text-xs text-ink-foreground/65">
                    <p>*Qualified artists are not currently signed up and not already referred to TattooMe.</p>
                    <p>The referred artist must sign up for the Starter plan or higher and become a paying member for you to receive credit.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <StatCard label="Referred artists" :value="num(stats?.referred ?? 0)" :icon="Users" :loading="statsReq.loading.value && !stats" :style="{ '--i': 0 }" hint="Joined TattooMe" />
        <StatCard label="Credit earned" :value="money(stats?.creditEarned ?? 0)" :icon="BadgeDollarSign" :loading="statsReq.loading.value && !stats" :style="{ '--i': 1 }" :hint="stats ? `${money(stats.creditAvailable)} not used yet` : null" />
        <StatCard label="Accepted" :value="num(stats?.accepted ?? 0)" :icon="UserCheck" :loading="statsReq.loading.value && !stats" :style="{ '--i': 2 }" />
        <StatCard label="Pending" :value="num(stats?.pending ?? 0)" :icon="Send" :loading="statsReq.loading.value && !stats" :style="{ '--i': 3 }" hint="Waiting for a reply" />
    </div>

    <div class="mt-6">
        <Tabs
            v-model="tab"
            :tabs="[
                { value: 'mine', label: 'My referrals', count: stats?.total },
                { value: 'incoming', label: 'Incoming requests', count: stats?.incomingPending || undefined },
            ]"
        >
            <template #mine>
                <ListToolbar>
                    <SearchBox v-model="list.state.q" placeholder="Search name, email, phone, Instagram" />
                    <FilterSelect v-model="list.state.filters.status" label="Status" all-value="all" :options="REFERRAL_STATUS_OPTIONS" />
                    <DateRangePicker v-model="range" placeholder="Referred" />
                </ListToolbar>

                <DataTable :list="list" :columns="columns">
                    <template #cell-name="{ row }">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ row.name }}</p>
                            <p class="truncate text-xs text-muted-foreground">{{ row.email }}</p>
                        </div>
                    </template>
                    <template #cell-status="{ row }"><ReferralStatusBadge :status="row.status" /></template>
                    <template #cell-phoneFormatted="{ row }"><span class="tabular text-muted-foreground">{{ row.phoneFormatted || '—' }}</span></template>
                    <template #cell-instagram="{ row }"><InstagramLink :handle="row.instagram" :url="row.instagramUrl" /></template>
                    <template #cell-credit="{ row }"><span class="tabular">{{ row.credit ? money(row.credit) : '—' }}</span></template>
                    <template #cell-createdAt="{ row }">
                        <div class="whitespace-nowrap">
                            <p class="text-muted-foreground">{{ fmtDate(row.createdAt) }}</p>
                            <p v-if="row.status === 'PENDING'" class="text-xs text-warning">{{ expiresLabel(row.expiresAt) }}</p>
                        </div>
                    </template>
                    <template #actions="{ row }">
                        <RowMenu :label="`Actions for ${row.name}`">
                            <MenuItem :icon="Pencil" :disabled="!row.editable" @select="openEdit(row)">Edit</MenuItem>
                            <MenuItem :icon="Send" :disabled="row.status !== 'PENDING'" @select="resend(row)">Resend reminder</MenuItem>
                            <MenuSeparator />
                            <MenuItem :icon="Trash2" tone="danger" :disabled="row.status === 'CREDIT' || row.status === 'DEBIT'" @select="remove(row)">Delete</MenuItem>
                        </RowMenu>
                    </template>
                    <template #empty>
                        <EmptyState :icon="UserPlus" :title="filtered ? 'No referrals match these filters' : 'You haven’t referred anyone yet'" :body="filtered ? 'Try a different search or clear the filters.' : `Invite an artist you know. You earn $${REFERRAL_CREDIT} when they become a paying member.`">
                            <template #action>
                                <Button v-if="filtered" variant="outline" size="sm" @click="clearFilters">Clear filters</Button>
                                <Button v-else size="sm" @click="openAdd"><Plus /> Add referral</Button>
                            </template>
                        </EmptyState>
                    </template>
                </DataTable>
            </template>

            <template #incoming>
                <div v-if="incoming.loading.value && !incoming.data.value" class="space-y-3">
                    <Skeleton v-for="i in 2" :key="i" class="h-20 w-full rounded-xl" />
                </div>
                <Card v-else-if="incoming.error.value"><LoadError :error="incoming.error.value" @retry="incoming.reload()" /></Card>
                <Card v-else-if="!incomingRows.length">
                    <EmptyState :icon="Inbox" title="No incoming referrals" body="When another artist refers you using your account email, it will show up here." />
                </Card>
                <ul v-else class="space-y-3">
                    <li v-for="(r, i) in incomingRows" :key="r.id" class="card stagger flex flex-col gap-3 p-4 sm:flex-row sm:items-center" :style="{ '--i': i }">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium">{{ r.referredBy.name }}</p>
                                <ReferralStatusBadge :status="r.status" />
                            </div>
                            <p class="mt-0.5 text-[13px] text-muted-foreground">
                                <template v-if="r.referredBy.shopName">Shop: {{ r.referredBy.shopName }} · </template>Referred you {{ fmtDate(r.createdAt) }}
                                <template v-if="r.actionable && r.status === 'PENDING' && r.expiresAt"> · {{ expiresLabel(r.expiresAt) }}</template>
                            </p>
                        </div>
                        <div v-if="r.actionable" class="flex gap-2">
                            <Button variant="outline" size="sm" :loading="acting === `${r.id}:reject`" :disabled="!!acting" @click="answer(r, 'reject')"><X /> Reject</Button>
                            <Button size="sm" :loading="acting === `${r.id}:accept`" loading-text="Accepting" :disabled="!!acting" @click="answer(r, 'accept')"><Check /> Accept</Button>
                        </div>
                        <Badge v-else tone="neutral">No action needed</Badge>
                    </li>
                </ul>
            </template>
        </Tabs>
    </div>

    <ReferralFormModal v-model:open="formOpen" :referral="editing" @saved="refresh" />
</template>
