<script setup>
import { computed } from 'vue';
import { FileDown, FileText, Receipt, Wallet } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { cn, money } from '@/lib/utils';
import { useList } from '@/composables/useList';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import StatCard from '@/components/ui/StatCard.vue';
import CustomerStatus from '@/components/customer/CustomerStatus.vue';

/** Customer › Invoices: own payments only, PDF download. */
const list = useList('/customer/invoices', { sort: '-date', pageSize: 20, filters: { from: '', to: '', balance: 'all' } });
const summary = useRequest(() => api.get('/customer/invoices/summary'));
const s = computed(() => summary.data.value);
const f = list.state.filters;
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (r) => Object.assign(list.state.filters, { from: r?.from ?? '', to: r?.to ?? '' }),
});
const columns = [
    { key: 'invoice', label: 'Invoice', primary: true },
    { key: 'artist', label: 'Artist' },
    { key: 'appointment', label: 'Appointment', hideOnMobile: true },
    { key: 'price', label: 'Price', sortKey: 'price', align: 'right', hideOnMobile: true },
    { key: 'paid', label: 'Paid', align: 'right' },
    { key: 'tips', label: 'Tips', align: 'right', hideOnMobile: true },
    { key: 'fees', label: 'Fees', align: 'right', hideOnMobile: true },
    { key: 'due', label: 'Due', sortKey: 'due', align: 'right' },
    { key: 'status', label: 'Status' },
    { key: 'date', label: 'Date', sortKey: 'date', class: 'whitespace-nowrap' },
];
</script>

<template>
    <PageHeader title="Invoices" description="Receipts for every tattoo you've paid for. Download a PDF any time." />
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <StatCard label="Invoices" :icon="FileText" :loading="!s" :value="s?.count.toLocaleString()" :style="{ '--i': 0 }" />
        <StatCard label="Total paid" :icon="Wallet" :loading="!s" :value="s ? money(s.paid) : null" hint="Including tips" :style="{ '--i': 1 }" />
        <StatCard label="Balance due" :icon="Receipt" :loading="!s" :style="{ '--i': 2 }">
            <template v-if="s" #value><span :class="cn(s.due > 0 && 'text-danger')">{{ money(s.due) }}</span></template>
        </StatCard>
    </div>
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search design" />
        <DateRangePicker v-model="range" />
        <FilterSelect v-model="list.state.filters.balance" label="Balance" all-value="all" :options="[{ value: 'due', label: 'Balance due' }, { value: 'paid', label: 'Paid in full' }]" />
    </ListToolbar>
    <DataTable :list="list" :columns="columns">
        <template #cell-invoice="{ row }">
            <div class="min-w-0">
                <p class="font-medium">{{ row.invoiceNumber }}</p>
                <p class="truncate text-xs text-muted-foreground">{{ row.design ?? 'Tattoo' }}{{ row.placement ? ` · ${row.placement}` : '' }}</p>
            </div>
        </template>
        <template #cell-artist="{ row }">{{ row.artist?.name ?? '—' }}</template>
        <template #cell-appointment="{ row }"><span class="text-muted-foreground">{{ row.appointment?.identifier ? `#${row.appointment.identifier}` : 'Walk-in' }}</span></template>
        <template #cell-price="{ row }">{{ money(row.price) }}</template>
        <template #cell-paid="{ row }">{{ money(row.paid) }}</template>
        <template #cell-tips="{ row }">{{ row.tips ? money(row.tips) : '—' }}</template>
        <template #cell-fees="{ row }">{{ row.fees ? money(row.fees) : '—' }}</template>
        <template #cell-due="{ row }"><span :class="row.due > 0 ? 'font-medium text-danger' : 'text-muted-foreground'">{{ money(row.due) }}</span></template>
        <template #cell-status="{ row }"><CustomerStatus :status="row.status" short /></template>
        <template #cell-date="{ row }">{{ fmtDate(row.date) }}</template>
        <template #actions="{ row }">
            <Button variant="ghost" size="icon-sm" class="text-muted-foreground" :href="api.url(`/customer/invoices/${row.id}/pdf`)" download :aria-label="`Download ${row.invoiceNumber}`" title="Download PDF"><FileDown /></Button>
        </template>
        <template #empty>
            <EmptyState :icon="Receipt" :title="f.from || list.state.q ? 'No invoices match' : 'No invoices yet'" body="When your artist records a payment, the receipt appears here." />
        </template>
    </DataTable>
</template>
