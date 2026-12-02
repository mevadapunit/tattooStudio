<script setup>
import { computed, ref } from 'vue';
import { BarChart3, Landmark, Wallet } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { money } from '@/lib/utils';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import StatCard from '@/components/ui/StatCard.vue';
import ArtistCell from '@/components/billing/ArtistCell.vue';
import ExportMenu from '@/components/billing/ExportMenu.vue';
import SubscriptionPill from '@/components/billing/SubscriptionPill.vue';

/** Admin › Subscription report (admin-only, masked bank numbers) with tier 1/2/3 exports. */
const list = useList('/billing/admin/report', { sort: '-id', filters: { plan: '', status: '', paymentOption: 'all', from: '', to: '' } });
const f = list.state.filters;
const x = computed(() => list.extra);
const plans = ref([]);
api.get('/billing/admin/artists/counts').then((r) => (plans.value = r.plans)).catch(() => {});
const tiers = computed(() => plans.value.filter((p) => p.id >= 1 && p.id <= 3).sort((a, b) => a.id - b.id));
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (r) => Object.assign(f, { from: r?.from ?? '', to: r?.to ?? '' }),
});

const columns = [
    { key: 'artist', label: 'Artist', primary: true },
    { key: 'plan', label: 'Plan' },
    { key: 'price', label: 'Price (now)', align: 'right' },
    { key: 'paid', label: 'Paid', align: 'right' },
    { key: 'bank', label: 'ACH bank', hideOnMobile: true },
    { key: 'status', label: 'Status' },
    { key: 'period', label: 'Period', sortKey: 'expiresAt' },
    { key: 'created', label: 'Created', sortKey: 'createdAt', hideOnMobile: true },
];
</script>

<template>
    <PageHeader title="Subscription report" description="Every subscription period with filters, totals and tier exports. Bank numbers are always masked.">
        <template #actions>
            <ExportMenu
                path="/billing/admin/report/export"
                :query="{ ...list.query, sort: undefined }"
                :variants="[{ label: 'All filtered rows', query: {} }, ...tiers.map((t) => ({ label: `Tier ${t.id} · ${t.name}`, query: { tier: t.id } }))]"
            />
        </template>
    </PageHeader>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <StatCard label="Total subscription amount" :value="x.totals ? money(x.totals.listPrice) : null" :loading="list.loading" :icon="Wallet" hint="Sum of plan prices (list price)" />
        <StatCard label="Amount paid" :value="x.totals ? money(x.totals.amountPaid) : null" :loading="list.loading" :icon="Landmark" hint="Collected by ACH" />
        <StatCard label="Subscriptions" :value="x.totals?.rows.toLocaleString()" :loading="list.loading" :icon="BarChart3" />
    </div>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search artist" />
        <FilterSelect v-model="f.plan" label="Plan" :options="plans.map((p) => ({ value: String(p.id), label: p.name }))" />
        <FilterSelect v-model="f.status" label="Status" :options="(x.statuses ?? []).map((s) => ({ value: s.value, label: s.value, count: s.count }))" />
        <FilterSelect
            v-model="f.paymentOption"
            label="Payment"
            all-value="all"
            :options="[
                { value: 'ach', label: 'ACH' },
                { value: 'zelle', label: 'Zelle (legacy)' },
                { value: 'none', label: 'None (free / admin)' },
            ]"
        />
        <DateRangePicker v-model="range" placeholder="Created" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="(r) => (r.artist ? `/admin/subscriptions/${r.artist.id}` : null)">
        <template #cell-artist="{ row }"><ArtistCell :artist="row.artist" /></template>
        <template #cell-plan="{ row }"><Badge :tone="row.badge.tone">{{ row.badge.label }}</Badge></template>
        <template #cell-price="{ row }">
            <span>
                {{ money(row.price) }}
                <span v-if="row.currentPrice != null && row.currentPrice !== row.price" class="block text-xs text-muted-foreground">now {{ money(row.currentPrice) }}</span>
            </span>
        </template>
        <template #cell-paid="{ row }">{{ money(row.amountPaid) }}</template>
        <template #cell-bank="{ row }">
            <span v-if="row.bank.name || row.bank.account" class="whitespace-nowrap">
                <span class="block">{{ row.bank.name ?? 'Bank' }}</span>
                <span class="tabular text-xs text-muted-foreground">Acct {{ row.bank.account ?? '—' }} · Rtg {{ row.bank.routing ?? '—' }}</span>
            </span>
            <span v-else class="text-muted-foreground">—</span>
        </template>
        <template #cell-status="{ row }"><SubscriptionPill :pill="row.pill" /></template>
        <template #cell-period="{ row }">
            <span class="tabular whitespace-nowrap text-muted-foreground">{{ fmtDate(row.startDate) }} – {{ fmtDate(row.expiresAt) }}</span>
        </template>
        <template #cell-created="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #empty>
            <EmptyState :icon="BarChart3" title="No subscriptions match these filters" />
        </template>
    </DataTable>
</template>
