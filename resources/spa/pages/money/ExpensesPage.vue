<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Archive, ArchiveRestore, Hash, Pencil, Plus, Printer, Receipt, Tags, Trash2, TrendingUp } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { fmtDate } from '@/lib/format';
import { money } from '@/lib/utils';
import { EXPENSE_CATEGORIES, EXPENSE_METHODS, moneyRole, usePanelBase } from '@/lib/money';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import Tabs from '@/components/ui/Tabs.vue';
import ExportMenu from '@/components/billing/ExportMenu.vue';
import ArtistPicker from '@/components/money/ArtistPicker.vue';
import ExpenseCatalog from '@/components/money/ExpenseCatalog.vue';
import ExpenseSheet from '@/components/money/ExpenseSheet.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';

/** Expenses (+ the admin-only Catalog tab for expense items). */
const route = useRoute();
const router = useRouter();
const base = usePanelBase();
const { multi, isAdmin } = moneyRole();
const tab = ref(route.query.tab === 'catalog' && isAdmin ? 'catalog' : 'expenses');
watch(tab, (v) => router.replace({ query: v === 'catalog' ? { tab: 'catalog' } : {} }));

const list = useList('/money/expenses', { sort: '-transactionDate', filters: { status: 'active', from: '', to: '', category: '', paymentMethod: '', artistId: '' } });
const f = list.state.filters;
const summary = ref(null);
const items = ref([]);
const editing = ref(null);
const selected = ref([]);
const busy = ref(false);
const filterQuery = computed(() => {
    const out = { q: list.state.q || undefined };
    for (const [k, v] of Object.entries(f)) if (v && v !== 'all') out[k] = v;
    return out;
});
const loadSummary = async () => (summary.value = await api.get('/money/expenses/summary', filterQuery.value).catch(() => summary.value));
const loadItems = async () => (items.value = await api.get('/money/expenses/items').catch(() => []));
watch(filterQuery, loadSummary, { deep: true });
onMounted(() => (loadSummary(), loadItems()));
const refresh = () => (list.reload(), loadSummary());
const s = computed(() => summary.value);
const delta = computed(() => (s.value?.previous?.total ? ((s.value.total - s.value.previous.total) / s.value.previous.total) * 100 : null));
const printHref = computed(() => router.resolve({ path: `${base.value}/expenses/print`, query: filterQuery.value }).href);

async function archive(ids, archived, label) {
    const what = label ?? (ids.length === 1 ? 'this expense' : `${ids.length} expenses`);
    const ok = await confirmAction(archived ? { title: `Archive ${what}?`, description: 'Archived expenses are hidden from the active list. You can restore them any time.', confirmLabel: 'Archive' } : { title: `Restore ${what}?`, description: 'They move back to the active expenses list.', confirmLabel: 'Restore' });
    if (!ok) return;
    busy.value = true;
    try {
        toast.success((await api.post('/money/expenses/archive', { ids, archived })).message);
        selected.value = [];
        refresh();
    } finally {
        busy.value = false;
    }
}
async function remove(r) {
    if (!(await confirmAction({ title: 'Delete this expense?', description: `${r.item} · ${money(r.amount)} on ${fmtDate(r.date)}. This can't be undone.`, confirmLabel: 'Delete expense', tone: 'danger' }))) return;
    toast.success((await api.delete(`/money/expenses/${r.id}`)).message);
    refresh();
}
const columns = computed(() => [
    { key: 'item', label: 'Expense', sortKey: 'item', primary: true },
    ...(multi ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'paymentMethod', label: 'Method', sortKey: 'paymentMethod', hideOnMobile: true },
    { key: 'note', label: 'Note', hideOnMobile: true },
    { key: 'date', label: 'Date', sortKey: 'transactionDate', class: 'whitespace-nowrap' },
    { key: 'amount', label: 'Amount', sortKey: 'amount', align: 'right' },
]);
const selRows = computed(() => list.rows.filter((r) => selected.value.includes(r.id)));
</script>

<template>
    <MoneyGate>
        <PageHeader title="Expenses" :description="multi ? 'Business expenses logged for your artists.' : 'Track your business expenses — supplies, rent, software and more.'">
            <template v-if="tab === 'expenses'" #actions>
                <Button variant="outline" size="sm" :href="printHref" target="_blank"><Printer /> Print</Button>
                <ExportMenu path="/money/expenses/export" :query="filterQuery" />
                <Button size="sm" @click="editing = 'new'"><Plus /> Add expense</Button>
            </template>
        </PageHeader>

        <Tabs v-if="isAdmin" v-model="tab" :tabs="[{ value: 'expenses', label: 'Expenses' }, { value: 'catalog', label: 'Catalog' }]">
            <template #catalog><div class="pt-4"><ExpenseCatalog @changed="loadItems" /></div></template>
            <template #expenses><div /></template>
        </Tabs>

        <div v-if="tab === 'expenses'" :class="isAdmin && 'pt-4'">
            <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatCard :style="{ '--i': 0 }" label="Total spent" :icon="Receipt" :loading="!s" :value="s && money(s.total)" :delta="delta" :hint="f.from ? `${fmtDate(f.from)} – ${fmtDate(f.to || f.from)}` : 'All time'" />
                <StatCard :style="{ '--i': 1 }" label="Expenses" :icon="Hash" :loading="!s" :value="s?.count.toLocaleString()" />
                <StatCard :style="{ '--i': 2 }" label="Average" :icon="TrendingUp" :loading="!s" :value="s && money(s.average)" />
                <StatCard :style="{ '--i': 3 }" label="Top category" :icon="Tags" :loading="!s" :hint="s?.byCategory[0] ? money(s.byCategory[0].total) : null">
                    <template #value><span class="text-lg">{{ s?.byCategory[0]?.label ?? '—' }}</span></template>
                </StatCard>
            </div>

            <Card v-if="!s || s.byCategory.length" class="mb-6">
                <CardHeader title="By category" description="Where the money goes for the current filters" />
                <CardBody>
                    <div v-if="!s" class="space-y-3"><Skeleton v-for="i in 4" :key="i" class="h-5" /></div>
                    <ul v-else class="grid gap-x-8 gap-y-2.5 md:grid-cols-2">
                        <li v-for="c in s.byCategory.slice(0, 10)" :key="c.label">
                            <button type="button" class="group w-full text-left" @click="c.category && (f.category = f.category === c.category ? '' : c.category)">
                                <div class="mb-1 flex items-baseline justify-between gap-3 text-[13px]">
                                    <span :class="['truncate font-medium group-hover:text-primary', f.category === c.category && 'text-primary']">{{ c.label }}</span>
                                    <span class="tabular shrink-0 text-muted-foreground">{{ money(c.total) }} · {{ c.count }}</span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-muted"><div class="h-full rounded-full bg-primary/70" :style="{ width: `${s.total ? (c.total / s.total) * 100 : 0}%` }" /></div>
                            </button>
                        </li>
                    </ul>
                </CardBody>
            </Card>

            <ListToolbar>
                <Segmented v-model="f.status" :options="[{ value: 'active', label: 'Active', count: s?.counts.active }, { value: 'archived', label: 'Archived', count: s?.counts.archived }, { value: 'all', label: 'All', count: s?.counts.all }]" @update:model-value="selected = []" />
                <SearchBox v-model="list.state.q" placeholder="Search item, category, note" />
                <DateRangePicker :model-value="{ from: f.from || undefined, to: f.to || undefined }" @update:model-value="(r) => ((f.from = r?.from ?? ''), (f.to = r?.to ?? ''))" />
                <div v-if="multi" class="w-full sm:w-56"><ArtistPicker size="sm" :model-value="f.artistId ? Number(f.artistId) : null" clearable all-label="All artists" @select="(a) => (f.artistId = a ? String(a.id) : '')" /></div>
                <FilterSelect v-model="f.category" label="Category" :options="EXPENSE_CATEGORIES" />
                <FilterSelect v-model="f.paymentMethod" label="Method" :options="EXPENSE_METHODS.map((m) => ({ value: m, label: m }))" />
            </ListToolbar>

            <DataTable v-model:selected="selected" :list="list" :columns="columns" selectable clickable @row-click="(r) => (editing = r)">
                <template #cell-item="{ row }">
                    <div class="min-w-0">
                        <p class="flex items-center gap-1.5 truncate font-medium">{{ row.item }}<Badge v-if="row.auto" tone="neutral">Auto</Badge><Badge v-if="row.isArchived" tone="neutral">Archived</Badge></p>
                        <p class="truncate text-xs text-muted-foreground">{{ row.categoryLabel }}</p>
                    </div>
                </template>
                <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist.name }}</span></template>
                <template #cell-paymentMethod="{ row }"><span class="text-muted-foreground">{{ row.paymentMethod ?? '—' }}</span></template>
                <template #cell-note="{ row }"><span class="line-clamp-1 max-w-56 text-muted-foreground">{{ row.note || '—' }}</span></template>
                <template #cell-date="{ row }">{{ fmtDate(row.date) }}</template>
                <template #cell-amount="{ row }"><span class="font-medium">{{ money(row.amount) }}</span></template>
                <template #actions="{ row }">
                    <RowMenu :label="`Actions for expense ${row.id}`">
                        <MenuItem :icon="Pencil" @select="editing = row">Edit</MenuItem>
                        <MenuItem v-if="row.isArchived" :icon="ArchiveRestore" @select="archive([row.id], false, 'this expense')">Restore</MenuItem>
                        <MenuItem v-else :icon="Archive" @select="archive([row.id], true, 'this expense')">Archive</MenuItem>
                        <MenuSeparator />
                        <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
                    </RowMenu>
                </template>
                <template #bulk="{ keys }">
                    <Button v-if="selRows.some((r) => !r.isArchived)" size="sm" variant="outline" :loading="busy" @click="archive([...keys], true)"><Archive /> Archive {{ keys.length }}</Button>
                    <Button v-if="selRows.some((r) => r.isArchived)" size="sm" variant="outline" :loading="busy" @click="archive([...keys], false)"><ArchiveRestore /> Restore</Button>
                </template>
                <template #empty>
                    <EmptyState :icon="Receipt" :title="list.state.q || f.from || f.category ? 'No expenses match these filters' : f.status === 'archived' ? 'No archived expenses' : 'No expenses yet'" body="Log supplies, rent, software and other business costs.">
                        <template #action><Button size="sm" @click="editing = 'new'"><Plus /> Add expense</Button></template>
                    </EmptyState>
                </template>
            </DataTable>
        </div>
        <ExpenseSheet :expense="editing" :items="items" @close="editing = null" @saved="refresh" />
    </MoneyGate>
</template>
