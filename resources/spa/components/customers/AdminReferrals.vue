<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { BadgeDollarSign, Clock, Share2, UserCheck, Users } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { money } from '@/lib/utils';
import { expiresLabel, REFERRAL_STATUS_OPTIONS } from '@/lib/customers';
import { useList } from '@/composables/useList';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import StatCard from '@/components/ui/StatCard.vue';
import InstagramLink from './InstagramLink.vue';
import ReferralStatusBadge from './ReferralStatusBadge.vue';

/** Admin › Referrals (tattoome-next AdminReferrals): every artist-to-artist referral. */
const list = useList('/admin/referrals', { sort: '-createdAt', filters: { status: 'all', from: '', to: '' } });
const countsReq = useRequest(() => api.get('/admin/referrals/counts'));
const c = computed(() => countsReq.data.value);
const pending = computed(() => countsReq.loading.value && !c.value);
const accepted = computed(() => (c.value?.ACCEPT ?? 0) + (c.value?.CREDIT ?? 0) + (c.value?.DEBIT ?? 0));
const open = computed(() => (c.value?.PENDING ?? 0) + (c.value?.CONFIRMED ?? 0));
const range = computed({
    get: () => ({ from: list.state.filters.from || undefined, to: list.state.filters.to || undefined }),
    set: (v) => Object.assign(list.state.filters, { from: v?.from ?? '', to: v?.to ?? '' }),
});

const columns = [
    { key: 'name', label: 'Referred artist', sortKey: 'name', primary: true },
    { key: 'referrer', label: 'Referred by' },
    { key: 'status', label: 'Status', sortKey: 'status' },
    { key: 'joinedAs', label: 'Joined as', hideOnMobile: true },
    { key: 'phoneFormatted', label: 'Phone', hideOnMobile: true },
    { key: 'instagram', label: 'Instagram', hideOnMobile: true },
    { key: 'credit', label: 'Credit', sortKey: 'credit', align: 'right' },
    { key: 'createdAt', label: 'Referred', sortKey: 'createdAt' },
];

const statusOptions = computed(() => [
    { value: 'all', label: 'All', count: c.value?.all },
    ...REFERRAL_STATUS_OPTIONS.map((o) => ({ ...o, count: c.value ? (c.value[o.value] ?? 0) : undefined })),
]);
const filtered = computed(() => Boolean(list.state.q || list.state.filters.status !== 'all' || list.state.filters.from));
</script>

<template>
    <PageHeader title="Referrals" description="Every artist-to-artist referral, its status and the credit it earned." />

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <StatCard label="Total referrals" :value="c?.all ?? 0" :icon="Share2" :loading="pending" :style="{ '--i': 0 }" />
        <StatCard label="Joined" :value="accepted" :icon="UserCheck" :loading="pending" :style="{ '--i': 1 }" hint="Accepted, credited or used" />
        <StatCard label="Open" :value="open" :icon="Clock" :loading="pending" :style="{ '--i': 2 }" hint="Pending or confirmed" />
        <StatCard label="Credit issued" :value="money(c?.creditIssued ?? 0)" :icon="BadgeDollarSign" :loading="pending" :style="{ '--i': 3 }" />
    </div>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, phone, Instagram" />
        <DateRangePicker v-model="range" placeholder="Referred" />
    </ListToolbar>
    <div class="mb-3">
        <Segmented v-model="list.state.filters.status" label="Referral status" :options="statusOptions" />
    </div>

    <DataTable :list="list" :columns="columns">
        <template #cell-name="{ row }">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ row.name }}</p>
                <p class="truncate text-xs text-muted-foreground">{{ row.email }}</p>
            </div>
        </template>
        <template #cell-referrer="{ row }">
            <RouterLink :to="`/admin/artists/${row.referrer.id}`" class="font-medium text-primary hover:underline" @click.stop>{{ row.referrer.name }}</RouterLink>
        </template>
        <template #cell-status="{ row }">
            <div class="space-y-0.5">
                <ReferralStatusBadge :status="row.status" />
                <p v-if="row.status === 'PENDING'" class="text-xs text-muted-foreground">{{ expiresLabel(row.expiresAt) }}</p>
            </div>
        </template>
        <template #cell-joinedAs="{ row }">
            <RouterLink v-if="row.joinedAs" :to="`/admin/artists/${row.joinedAs.id}`" class="text-primary hover:underline" @click.stop>{{ row.joinedAs.name ?? `Artist #${row.joinedAs.id}` }}</RouterLink>
            <span v-else class="text-muted-foreground">—</span>
        </template>
        <template #cell-phoneFormatted="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ row.phoneFormatted || '—' }}</span></template>
        <template #cell-instagram="{ row }"><InstagramLink :handle="row.instagram" :url="row.instagramUrl" /></template>
        <template #cell-credit="{ row }"><span class="tabular">{{ row.credit ? money(row.credit) : '—' }}</span></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #empty>
            <EmptyState
                :icon="Users"
                :title="filtered ? 'No referrals match these filters' : 'No referrals yet'"
                :body="filtered ? 'Try a different search, status or date range.' : 'Referrals artists send from their Referrals page will appear here.'"
            />
        </template>
    </DataTable>
</template>
