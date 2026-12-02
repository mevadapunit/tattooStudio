<script setup>
import { computed, ref } from 'vue';
import { FileBarChart } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ExportMenu from '@/components/billing/ExportMenu.vue';

/** Admin › Artist report (tattoome-next ArtistReport): active (non-held) artists, rep / tier / sign-up filters, exports. */
const list = useList('/artist-report', { sort: '-createdAt', filters: { salesRep: '', tier: '', from: '', to: '' } });
const f = list.state.filters;
const options = ref({ salesReps: [], tiers: [] });
api.get('/artist-report/filters').then((o) => (options.value = o)).catch(() => {});
const hasFilters = computed(() => Boolean(list.state.q || f.salesRep || f.tier || f.from || f.to));
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (v) => Object.assign(f, { from: v?.from ?? '', to: v?.to ?? v?.from ?? '' }),
});
function reset() {
    list.state.q = '';
    Object.assign(f, { salesRep: '', tier: '', from: '', to: '' });
}
const TIER_TONE = { Starter: 'info', Premium: 'success', Elite: 'accent', 'Limited Access': 'warning', Limited: 'neutral', 'Trial Expired': 'danger', 'No plan': 'neutral' };

const columns = [
    { key: 'name', label: 'Artist', sortKey: 'name', primary: true },
    { key: 'phone', label: 'Phone', hideOnMobile: true },
    { key: 'createdAt', label: 'Signed up', sortKey: 'createdAt' },
    { key: 'rep', label: 'Sales rep', hideOnMobile: true },
    { key: 'tier', label: 'Tier' },
    { key: 'city', label: 'Location', sortKey: 'city', hideOnMobile: true },
    { key: 'cc', label: 'CC %', align: 'right', hideOnMobile: true },
];
</script>

<template>
    <PageHeader title="Artist report" description="Active artists with their sales rep, plan tier and card fee. Accounts on hold are excluded from the report and exports.">
        <template #actions><ExportMenu path="/artist-report/export" :query="list.query" /></template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, phone, city, state" />
        <FilterSelect v-model="f.salesRep" label="Sales rep" :options="options.salesReps" />
        <FilterSelect v-model="f.tier" label="Tier" :options="options.tiers" />
        <DateRangePicker v-model="range" placeholder="Sign-up date" />
        <template v-if="hasFilters" #actions><Button variant="ghost" size="sm" @click="reset">Reset</Button></template>
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="(r) => `/admin/artists/${r.id}`">
        <template #cell-name="{ row }">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ row.name }}</p>
                <p class="truncate text-xs text-muted-foreground">{{ row.email }}</p>
            </div>
        </template>
        <template #cell-phone="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ row.phoneFormatted || '—' }}</span></template>
        <template #cell-createdAt="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ fmtDate(row.signUpDate) }}</span></template>
        <template #cell-rep="{ row }"><span class="text-muted-foreground">{{ row.salesRep }}</span></template>
        <template #cell-tier="{ row }"><Badge :tone="TIER_TONE[row.tier] ?? 'neutral'">{{ row.tier }}</Badge></template>
        <template #cell-city="{ row }"><span class="text-muted-foreground">{{ [row.city, row.state].filter(Boolean).join(', ') || '—' }}</span></template>
        <template #cell-cc="{ row }"><span class="tabular">{{ row.ccCharge != null ? `${row.ccCharge.toFixed(2)}%` : '—' }}</span></template>
        <template #empty>
            <EmptyState :icon="FileBarChart" :title="hasFilters ? 'No artists match these filters' : 'No artists yet'" :body="hasFilters ? 'Try widening the date range or clearing a filter.' : null">
                <template v-if="hasFilters" #action><Button variant="outline" size="sm" @click="reset">Clear filters</Button></template>
            </EmptyState>
        </template>
    </DataTable>
</template>
