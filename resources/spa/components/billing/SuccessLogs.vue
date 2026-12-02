<script setup>
import { computed } from 'vue';
import { CheckCircle2, Receipt } from 'lucide-vue-next';
import { fmtDateTime } from '@/lib/format';
import { money } from '@/lib/utils';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import StatCard from '@/components/ui/StatCard.vue';
import ArtistCell from './ArtistCell.vue';
import ExportMenu from './ExportMenu.vue';
import StripeId from './StripeId.vue';
import { useLogOptions } from './logOptions';

/** Admin › Billing logs › Successful payments (+ export). */
const list = useList('/billing/admin/logs/success', { sort: '-paidAt', pageSize: 10, filters: { from: '', to: '', artistId: '', plan: '' } });
const f = list.state.filters;
const opts = useLogOptions();
const x = computed(() => list.extra);
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (r) => Object.assign(f, { from: r?.from ?? '', to: r?.to ?? '' }),
});
const tone = (name) => (String(name).startsWith('Limited') ? 'warning' : name === 'Elite' ? 'accent' : 'info');

const columns = [
    { key: 'artist', label: 'Artist', primary: true },
    { key: 'plan', label: 'Plan', sortKey: 'planName' },
    { key: 'amountPaid', label: 'Amount paid', align: 'right', sortKey: 'amountPaid' },
    { key: 'customer', label: 'Stripe customer', hideOnMobile: true },
    { key: 'intent', label: 'Payment intent', hideOnMobile: true },
    { key: 'paidAt', label: 'Date', sortKey: 'paidAt' },
];
</script>

<template>
    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <StatCard label="Payments" :value="list.meta?.total.toLocaleString()" :icon="Receipt" :loading="list.loading" />
        <StatCard label="Total collected" :value="x.totalAmount != null ? money(x.totalAmount) : null" :icon="CheckCircle2" :loading="list.loading" hint="Matches the current filters" />
        <StatCard label="Average" :value="list.meta?.total ? money(x.totalAmount / list.meta.total) : '—'" :loading="list.loading" />
    </div>
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search artist" />
        <DateRangePicker v-model="range" placeholder="Paid date" />
        <FilterSelect v-model="f.artistId" label="Artist" :options="opts?.artists ?? []" />
        <FilterSelect v-model="f.plan" label="Plan" :options="(opts?.successPlans ?? []).map((p) => ({ value: p.value, label: p.value, count: p.count }))" />
        <template #actions>
            <ExportMenu path="/billing/admin/logs/success/export" :query="list.query" />
        </template>
    </ListToolbar>
    <DataTable :list="list" :columns="columns">
        <template #cell-artist="{ row }"><ArtistCell :artist="row.artist" /></template>
        <template #cell-plan="{ row }"><Badge :tone="tone(row.planName)">{{ row.planName }}</Badge></template>
        <template #cell-amountPaid="{ row }"><span class="font-medium">{{ money(row.amountPaid) }}</span></template>
        <template #cell-customer="{ row }"><StripeId :id="row.stripeCustomerId" /></template>
        <template #cell-intent="{ row }"><StripeId :id="row.paymentIntentId" /></template>
        <template #cell-paidAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDateTime(row.paidAt) }}</span></template>
        <template #empty><EmptyState :icon="Receipt" title="No payments match these filters" /></template>
    </DataTable>
</template>
