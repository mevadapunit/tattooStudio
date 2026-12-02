<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Archive, ArchiveRestore, BadgeDollarSign, Ban, CreditCard, Eye, FileDown, FileText, HandCoins, ImagePlus, Mail, Plus, Printer, Receipt, Trash2, UserRound, Wallet } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { fmtDate } from '@/lib/format';
import { money } from '@/lib/utils';
import { methodLabel, moneyRole, PAYMENT_METHODS, reportQuery, statusOf, usePanelBase } from '@/lib/money';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import StatCard from '@/components/ui/StatCard.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import MedicalCell from '@/components/appointments/MedicalCell.vue';
import ExportMenu from '@/components/billing/ExportMenu.vue';
import ArtistPicker from '@/components/money/ArtistPicker.vue';
import InstallmentModal from '@/components/money/InstallmentModal.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';
import PaymentStatusBadge from '@/components/money/PaymentStatusBadge.vue';
import RevenueChart from '@/components/money/RevenueChart.vue';

/** Payments ledger shared by artist (own), sales (their artists) and admin (all artists). */
const route = useRoute();
const router = useRouter();
const base = usePanelBase();
const { multi, studioAdmin } = moneyRole();
const list = useList('/money/payments', { sort: '-date', filters: { status: 'active', from: '', to: '', customerId: '', method: '', balance: 'all', artistId: '' } });
const f = list.state.filters;
const selected = ref([]);
const installmentFor = ref(null);
const summary = ref(null);
const customers = ref([]);

const filterQuery = computed(() => {
    const out = { q: list.state.q || undefined };
    for (const [k, v] of Object.entries(f)) if (v && v !== 'all') out[k] = v;
    return out;
});
async function loadSummary() {
    summary.value = await api.get('/money/payments/summary', filterQuery.value).catch(() => summary.value);
}
async function loadCustomers() {
    customers.value = await api.get('/money/payments/customers', { artistId: f.artistId || undefined }).catch(() => []);
}
watch(filterQuery, loadSummary, { deep: true });
watch(() => f.artistId, loadCustomers);
onMounted(() => {
    loadSummary();
    loadCustomers();
    // ?new=1 (⌘K "Create") and ?appointmentId= (from an appointment) open the new payment page.
    if (route.query.new === '1' || route.query.appointmentId) router.replace({ path: `${base.value}/payments/new`, query: route.query.appointmentId ? { appointmentId: route.query.appointmentId } : {} });
});
const refresh = () => (list.reload(), loadSummary());

const t = computed(() => summary.value?.totals);
const prev = computed(() => summary.value?.previous);
const pct = (now, p) => (p ? ((now - p) / p) * 100 : null);
const reportHref = (kind) => router.resolve({ path: `${base.value}/payments/${kind}`, query: reportQuery(f, list.state.q) }).href;

const columns = computed(() => [
    { key: 'quick', label: 'Installment / Print invoice', class: 'whitespace-nowrap', hideOnMobile: true },
    { key: 'customer', label: 'Customer', sortKey: 'customer', primary: true },
    { key: 'medical', label: 'Medical', hideOnMobile: true },
    ...(multi ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'price', label: 'Price', sortKey: 'price', align: 'right', hideOnMobile: true },
    { key: 'paid', label: 'Paid', sortKey: 'paid', align: 'right' },
    { key: 'due', label: 'Due', sortKey: 'due', align: 'right' },
    { key: 'cc', label: 'CC fees', align: 'right', hideOnMobile: true },
    { key: 'tips', label: 'Tips', sortKey: 'tips', align: 'right', hideOnMobile: true },
    { key: 'tipCcFees', label: 'Tip CC fees', align: 'right', hideOnMobile: true },
    { key: 'status', label: 'Status' },
    { key: 'date', label: 'Date', sortKey: 'date', class: 'whitespace-nowrap' },
]);

const selectedRows = computed(() => list.rows.filter((r) => selected.value.includes(r.id)));
const archivable = computed(() => selectedRows.value.filter((r) => !r.isArchived && r.due <= 0).length);
const restorable = computed(() => selectedRows.value.filter((r) => r.isArchived).length);
const busy = ref(false);

async function setArchived(ids, archived, label) {
    const what = label ?? (ids.length === 1 ? 'this payment' : `${ids.length} payments`);
    const ok = await confirmAction(archived ? { title: `Archive ${what}?`, description: 'Archived payments are hidden from the active list. You can restore them any time.', confirmLabel: 'Archive' } : { title: `Restore ${what}?`, description: 'They move back to the active payments list.', confirmLabel: 'Restore' });
    if (!ok) return;
    busy.value = true;
    try {
        const r = await api.post('/money/payments/archive', { ids, archived });
        (r.updated ? toast.success : toast.warning)(r.message);
        selected.value = [];
        refresh();
    } finally {
        busy.value = false;
    }
}
async function askClear(r) {
    const fee = r.ccFeesPending + r.tipFeePending;
    if (!(await confirmAction({ title: 'Clear card reimbursement?', description: `Marks every card payment on ${r.customer.name}'s payment as reimbursed to the artist${fee ? ` (${money(fee)} in card fees settled)` : ''}.`, confirmLabel: 'Clear reimbursement', tone: 'primary' }))) return;
    const res = await api.post(`/money/payments/${r.id}/clear-cc`);
    toast.success(res.message);
    refresh();
}
async function askDelete(r) {
    if (!(await confirmAction({ title: `Delete invoice #${r.id}?`, description: 'The payment and its installment history are removed permanently. The appointment is kept.', confirmLabel: 'Delete payment', tone: 'danger' }))) return;
    const res = await api.delete(`/money/payments/${r.id}`);
    toast.success(res.message);
    refresh();
}
async function sendReceipt(r) {
    if (!(await confirmAction({ title: 'Email the receipt?', description: `${r.customer.name} gets the receipt for this payment by email.`, confirmLabel: 'Send receipt', tone: 'primary' }))) return;
    try {
        toast.success((await api.post(`/money/payments/${r.id}/receipt`)).message);
    } catch (e) {
        toast.error(e.message);
    }
}
const filtered = computed(() => list.state.q || f.from || f.customerId || f.method);
</script>

<template>
    <MoneyGate>
        <PageHeader title="Payments" :description="multi ? 'Every payment across your artists — invoices, installments and card reimbursements.' : 'Your invoices, installments and card reimbursements.'">
            <template #actions>
                <RowMenu label="Reports">
                    <template #trigger><Button variant="outline" size="sm"><Printer /> Reports</Button></template>
                    <p class="px-2 py-1.5 text-xs font-medium text-muted-foreground">Uses the current filters</p>
                    <MenuItem :icon="FileText" :href="reportHref('report')" target="_blank">Payment report</MenuItem>
                    <MenuItem :icon="CreditCard" :href="reportHref('cc-due')" target="_blank">CC due report</MenuItem>
                    <MenuSeparator />
                    <MenuItem :icon="BadgeDollarSign" :to="`${base}/reports/1099`">1099 report</MenuItem>
                </RowMenu>
                <Tooltip :content="t ? (t.ccDue > 0 ? `${money(t.ccDue)} in card fees awaiting reimbursement` : 'No card reimbursements pending') : null">
                    <Button size="sm" variant="outline" :href="reportHref('cc-due')" target="_blank" :class="t?.ccDue > 0 && 'border-warning/40 bg-warning-soft text-[oklch(0.5_0.12_75)] hover:bg-warning-soft hover:brightness-95 dark:text-warning'"><CreditCard /> CC due</Button>
                </Tooltip>
                <ExportMenu path="/money/payments/export" :query="filterQuery" />
                <Button size="sm" :to="`${base}/payments/new`"><Plus /> Walk-in payment</Button>
            </template>
        </PageHeader>

        <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard :style="{ '--i': 0 }" label="Collected" :icon="Wallet" :loading="!t" :value="t && money(t.collected)" :delta="t && prev ? pct(t.collected, prev.collected) : null" :hint="t ? `${t.count.toLocaleString()} payment${t.count === 1 ? '' : 's'} · billed ${money(t.price)}` : null" />
            <StatCard :style="{ '--i': 1 }" label="Artist share" :icon="HandCoins" :loading="!t" :value="t && money(t.artist + t.tips)" :hint="t ? `incl. ${money(t.tips)} tips · shop ${money(t.shop)}` : null" />
            <StatCard :style="{ '--i': 2 }" label="Card fees" :icon="CreditCard" :loading="!t" :value="t && money(t.fees)" :hint="t ? (t.ccDue > 0 ? `${money(t.ccDue)} awaiting reimbursement` : 'All reimbursed') : null" />
            <StatCard :style="{ '--i': 3 }" label="Outstanding" :icon="Receipt" :loading="!t" hint="Balance still due from customers">
                <template #value><span :class="t?.due > 0 && 'text-danger'">{{ t ? money(t.due) : '' }}</span></template>
            </StatCard>
        </div>

        <ListToolbar>
            <Segmented
                v-model="f.status"
                :options="[
                    { value: 'active', label: 'Active', count: summary?.counts.active },
                    { value: 'archived', label: 'Archived', count: summary?.counts.archived },
                    { value: 'all', label: 'All', count: summary?.counts.all },
                ]"
                @update:model-value="selected = []"
            />
            <SearchBox v-model="list.state.q" placeholder="Search customer, design or #id" />
            <DateRangePicker :model-value="{ from: f.from || undefined, to: f.to || undefined }" @update:model-value="(r) => ((f.from = r?.from ?? ''), (f.to = r?.to ?? ''))" />
            <div v-if="multi" class="w-full sm:w-56">
                <ArtistPicker size="sm" :model-value="f.artistId ? Number(f.artistId) : null" clearable all-label="All artists" @select="(a) => ((f.artistId = a ? String(a.id) : ''), (f.customerId = ''))" />
            </div>
            <FilterSelect v-model="f.customerId" label="Customer" :options="customers.map((c) => ({ value: String(c.id), label: c.name, count: c.count }))" />
            <FilterSelect v-model="f.method" label="Method" :options="PAYMENT_METHODS" />
            <FilterSelect v-model="f.balance" label="Balance" all-value="all" :options="[{ value: 'due', label: 'Balance due' }, { value: 'paid', label: 'Paid in full' }]" />
        </ListToolbar>

        <DataTable v-model:selected="selected" :list="list" :columns="columns" selectable :row-to="(r) => `${base}/payments/${r.id}`">
            <template #cell-quick="{ row }">
                <div class="flex items-center gap-1.5">
                    <Button type="button" size="icon-sm" variant="outline" :disabled="row.due <= 0" :aria-label="row.due > 0 ? `Add installment (${money(row.due)} due)` : 'Paid in full'" @click.stop="installmentFor = row.id"><HandCoins /></Button>
                    <Button size="icon-sm" :href="router.resolve(`${base}/payments/${row.id}/invoice?print=1`).href" target="_blank" aria-label="Print invoice"><Printer /></Button>
                </div>
            </template>
            <template #cell-customer="{ row }">
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ row.customer.name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ row.design || '—' }}<template v-if="row.placement"> · {{ row.placement }}</template></p>
                </div>
            </template>
            <template #cell-medical="{ row }">
                <MedicalCell context="payment" :submitted="row.consent.submitted" :form-id="row.consent.formId" :target="row.appointment ? { appointmentId: row.appointment.id } : row.consent.quoteId ? { quoteId: row.consent.quoteId } : null" :can-view="!studioAdmin" @sent="refresh" />
            </template>
            <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist?.name ?? '—' }}</span></template>
            <template #cell-price="{ row }">{{ money(row.price) }}</template>
            <template #cell-paid="{ row }"><span class="font-medium">{{ money(row.paid) }}</span></template>
            <template #cell-due="{ row }"><span :class="row.due > 0 ? 'font-medium text-danger' : 'text-muted-foreground'">{{ money(row.due) }}</span></template>
            <template #cell-cc="{ row }">
                <Tooltip v-if="row.hasPendingCard" content="Card reimbursement pending — click to clear">
                    <button type="button" class="tabular rounded-md bg-warning-soft px-1.5 py-0.5 text-xs font-semibold text-[oklch(0.5_0.12_75)] ring-1 ring-inset ring-warning/25 transition hover:brightness-95 dark:text-warning" @click.stop="askClear(row)">{{ money(row.ccFeesPending + row.tipFeePending) }}</button>
                </Tooltip>
                <span v-else class="text-xs text-muted-foreground">{{ row.ccFeesTotal ? money(row.ccFeesTotal) : '—' }}</span>
            </template>
            <template #cell-tips="{ row }"><span :class="!row.tips && 'text-muted-foreground'">{{ row.tips ? money(row.tips) : '—' }}</span></template>
            <template #cell-tipCcFees="{ row }"><span :class="!row.tipCcFees && 'text-muted-foreground'">{{ row.tipCcFees ? money(row.tipCcFees) : '—' }}</span></template>
            <template #cell-status="{ row }">
                <div class="flex items-center gap-1.5">
                    <PaymentStatusBadge :status="statusOf(row)" :archived="row.isArchived" />
                    <span v-if="row.installments > 1" class="tabular text-xs text-muted-foreground" :title="`${row.installments} installments`">×{{ row.installments }}</span>
                </div>
            </template>
            <template #cell-date="{ row }">
                <div>
                    <p>{{ fmtDate(row.date) }}</p>
                    <p class="text-xs text-muted-foreground">{{ methodLabel(row.methods) }}</p>
                </div>
            </template>
            <template #actions="{ row }">
                <RowMenu :label="`Actions for payment ${row.id}`">
                    <MenuItem :icon="Eye" :to="`${base}/payments/${row.id}`">View details</MenuItem>
                    <MenuItem :icon="HandCoins" :disabled="row.due <= 0" @select="installmentFor = row.id">Add installment</MenuItem>
                    <MenuSeparator />
                    <MenuItem :icon="Printer" :href="router.resolve(`${base}/payments/${row.id}/invoice?print=1`).href" target="_blank">Print invoice</MenuItem>
                    <MenuItem :icon="FileDown" :href="api.url(`/money/payments/${row.id}/invoice.pdf`)">Download PDF</MenuItem>
                    <MenuItem :icon="Mail" @select="sendReceipt(row)">Email receipt</MenuItem>
                    <MenuItem :icon="ImagePlus" :to="`${base}/artworks?new=1&paymentId=${row.id}`">Upload artwork</MenuItem>
                    <MenuItem :icon="UserRound" :to="`${base}/customers/${row.customer.id}`">Customer & consent</MenuItem>
                    <MenuItem v-if="row.hasPendingCard" :icon="Ban" @select="askClear(row)">Clear CC reimbursement</MenuItem>
                    <MenuSeparator />
                    <MenuItem v-if="row.isArchived" :icon="ArchiveRestore" @select="setArchived([row.id], false, `invoice #${row.id}`)">Restore from archive</MenuItem>
                    <MenuItem v-else :icon="Archive" :disabled="row.due > 0" @select="setArchived([row.id], true, `invoice #${row.id}`)">{{ row.due > 0 ? 'Archive (balance due)' : 'Archive' }}</MenuItem>
                    <MenuItem :icon="Trash2" tone="danger" @select="askDelete(row)">Delete</MenuItem>
                </RowMenu>
            </template>
            <template #bulk="{ keys }">
                <Tooltip v-if="f.status !== 'archived'" :content="archivable < keys.length ? 'Only fully paid payments can be archived' : null">
                    <Button size="sm" variant="outline" :loading="busy" @click="setArchived([...keys], true, archivable === 1 ? '1 payment' : `${archivable} payments`)"><Archive /> Archive{{ archivable ? ` ${archivable}` : '' }}</Button>
                </Tooltip>
                <Button v-if="restorable > 0" size="sm" variant="outline" :loading="busy" @click="setArchived([...keys], false, restorable === 1 ? '1 payment' : `${restorable} payments`)"><ArchiveRestore /> Restore {{ restorable }}</Button>
            </template>
            <template #empty>
                <EmptyState
                    :icon="Wallet"
                    :title="filtered ? 'No payments match these filters' : f.status === 'archived' ? 'No archived payments' : 'No payments yet'"
                    :body="f.status === 'active' && !list.state.q ? 'Record a walk-in payment, or use “Make payment” on a confirmed appointment.' : 'Try a different date range or clear the filters.'"
                >
                    <template #action><Button v-if="f.status === 'active' && !list.state.q" size="sm" :to="`${base}/payments/new`"><Plus /> Walk-in payment</Button></template>
                </EmptyState>
            </template>
        </DataTable>

        <p v-if="t && t.ccDue > 0" class="mt-3 flex flex-wrap items-center gap-2 text-[13px] text-muted-foreground">
            <Badge tone="warning">{{ money(t.ccDue) }}</Badge> in card fees still awaiting reimbursement.
            <a :href="reportHref('cc-due')" target="_blank" class="font-medium text-primary hover:underline">Open the CC due report</a>
        </p>

        <div class="mt-6">
            <RevenueChart :points="summary?.chart.points" :granularity="summary?.chart.granularity ?? 'month'" :loading="!summary">
                <template v-if="t" #headline>
                    <p class="tabular mt-1 text-2xl font-semibold tracking-tight">{{ money(t.collected) }}</p>
                    <p class="text-xs text-muted-foreground">{{ f.from ? `${fmtDate(f.from)} – ${fmtDate(f.to || f.from)}` : 'All time' }}</p>
                </template>
            </RevenueChart>
        </div>

        <InstallmentModal :payment-id="installmentFor" @close="installmentFor = null" @saved="refresh" />
    </MoneyGate>
</template>
