<script setup>
import { computed, ref } from 'vue';
import { CalendarDays, CalendarPlus, CalendarX2, Eye, RefreshCcw, Wallet, XCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { money } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { useList } from '@/composables/useList';
import { useRequest } from '@/composables/useRequest';
import { apptHref } from '@/lib/customer/constants';
import { downloadFile } from '@/lib/customer/download';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Sheet from '@/components/ui/Sheet.vue';
import ArtistMini from '@/components/customer/ArtistMini.vue';
import CustomerStatus from '@/components/customer/CustomerStatus.vue';
import SummaryRow from '@/components/customer/SummaryRow.vue';

/** My appointments: status + Pay now, design, artist, date, amount; tabs, search, date range, design; ICS export. */
const TABS = [
    { value: 'all', label: 'All' },
    { value: 'upcoming', label: 'Upcoming' },
    { value: 'action', label: 'Deposit due' },
    { value: 'past', label: 'Past' },
    { value: 'cancelled', label: 'Cancelled' },
];
const list = useList('/customer/appointments', { sort: '-id', pageSize: 10, filters: { status: 'all', from: '', to: '', design: '' } });
const counts = useRequest(() => api.get('/customer/appointments/counts'), { initial: {} });
const designs = useRequest(() => api.get('/customer/appointments/designs'), { initial: { data: [] } });
const f = list.state.filters;
const filtered = computed(() => Boolean(list.state.q || f.from || f.to || f.design || f.status !== 'all'));
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (r) => Object.assign(list.state.filters, { from: r?.from ?? '', to: r?.to ?? '' }),
});
const reset = () => {
    list.state.q = '';
    Object.assign(list.state.filters, { status: 'all', from: '', to: '', design: '' });
};
const view = ref(null);
const viewOpen = computed({ get: () => Boolean(view.value), set: (v) => !v && (view.value = null) });

const exporting = ref(false);
async function exportIcs() {
    exporting.value = true;
    try {
        await downloadFile(api.url('/customer/appointments/export.ics', { status: f.status === 'all' ? '' : f.status, from: f.from, to: f.to, design: f.design, q: list.state.q }), 'tattoome-appointments.ics');
        toast.success('Calendar file downloaded');
    } catch (e) {
        toast.error(e instanceof Error ? e.message : 'Export failed. Please try again.');
    } finally {
        exporting.value = false;
    }
}

const columns = [
    { key: 'design', label: 'Appointment', primary: true },
    { key: 'status', label: 'Status' },
    { key: 'artist', label: 'Artist', hideOnMobile: true },
    { key: 'startAt', label: 'Date', sortKey: 'startAt' },
    { key: 'amount', label: 'Quoted', align: 'right' },
];
</script>

<template>
    <PageHeader title="Appointments" description="Your bookings, deposits and upcoming sessions.">
        <template #actions>
            <Button variant="outline" size="sm" :loading="exporting" loading-text="Exporting" @click="exportIcs"><CalendarPlus /> Export to calendar (.ics)</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search design, artist or ID" />
        <Segmented v-model="list.state.filters.status" label="Status" :options="TABS.map((t) => ({ ...t, count: counts.data.value?.[t.value] }))" />
        <DateRangePicker v-model="range" />
        <FilterSelect v-model="list.state.filters.design" label="Design" :options="(designs.data.value?.data ?? []).map((d) => ({ value: d, label: d }))" />
        <Button v-if="filtered" variant="ghost" size="sm" @click="reset">Reset</Button>
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="(a) => apptHref(a.identifier)">
        <template #cell-design="{ row }">
            <div class="min-w-0 max-w-64">
                <p class="truncate font-medium">{{ row.designName ?? 'Tattoo session' }}</p>
                <p class="tabular truncate text-xs text-muted-foreground">#{{ row.identifier }}</p>
            </div>
        </template>
        <template #cell-status="{ row }">
            <div class="flex flex-wrap items-center justify-end gap-2 md:justify-start">
                <CustomerStatus :status="row.status" :held-expired="row.heldExpired" />
                <Button v-if="row.canPay" size="xs" :to="apptHref(row.identifier, 'deposit')" @click.stop><Wallet /> Pay now</Button>
            </div>
        </template>
        <template #cell-artist="{ row }"><div class="max-w-56"><ArtistMini :artist="row.artist" /></div></template>
        <template #cell-startAt="{ row }">
            <div class="whitespace-nowrap">
                <p>{{ row.dateLabel ?? '—' }}</p>
                <p v-if="row.timeLabel" class="text-xs text-muted-foreground">{{ row.timeLabel }}</p>
            </div>
        </template>
        <template #cell-amount="{ row }"><span class="tabular">{{ money(row.totalQuote) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for #${row.identifier}`">
                <MenuItem :icon="Eye" @select="view = row">Quick view</MenuItem>
                <MenuItem v-if="row.canPay" :icon="Wallet" :to="apptHref(row.identifier, 'deposit')">Pay deposit</MenuItem>
                <template v-if="row.status !== 'CANCELLED'">
                    <MenuSeparator />
                    <MenuItem :icon="RefreshCcw" :to="apptHref(row.identifier, 'reschedule')" :disabled="!row.canReschedule">Reschedule</MenuItem>
                    <MenuItem :icon="XCircle" tone="danger" :to="apptHref(row.identifier, 'cancel')" :disabled="!row.canCancel">Cancel appointment</MenuItem>
                </template>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState
                :icon="filtered ? CalendarX2 : CalendarDays"
                :title="filtered ? 'No appointments match these filters' : 'No appointments yet'"
                :body="filtered ? 'Try clearing a filter.' : 'Once an artist prices your quote, book a time and it will show up here.'"
            >
                <template v-if="!filtered" #action><Button size="sm" to="/account/quotes">Go to my quotes</Button></template>
            </EmptyState>
        </template>
    </DataTable>

    <Sheet v-model:open="viewOpen" :title="view?.designName ?? 'Appointment'" :description="view ? `#${view.identifier}` : null">
        <div v-if="view" class="space-y-5">
            <CustomerStatus :status="view.status" :held-expired="view.heldExpired" />
            <ArtistMini :artist="view.artist" />
            <div class="divide-y rounded-xl border px-4">
                <SummaryRow label="Date" :value="view.dateLabel ?? '—'" />
                <SummaryRow label="Time" :value="view.timeLabel ? `${view.timeLabel} (Pacific)` : '—'" />
                <SummaryRow label="Quoted amount" :value="money(view.totalQuote)" strong />
                <SummaryRow v-if="view.deposit > 0" label="Deposit" :value="view.depositPaid ? `${money(view.depositPaid)} submitted` : money(view.deposit)" />
                <SummaryRow label="Reschedules used" :value="`${view.rescheduleCount} of ${view.rescheduleLimit}`" />
            </div>
            <div v-if="view.status !== 'CANCELLED'" class="grid grid-cols-2 gap-2">
                <Button v-if="view.canReschedule" variant="outline" :to="apptHref(view.identifier, 'reschedule')"><RefreshCcw /> Reschedule</Button>
                <Button v-else variant="outline" disabled><RefreshCcw /> Reschedule</Button>
                <Button v-if="view.canCancel" variant="outline" class="text-danger" :to="apptHref(view.identifier, 'cancel')"><XCircle /> Cancel</Button>
                <Button v-else variant="outline" class="text-danger" disabled><XCircle /> Cancel</Button>
            </div>
            <p v-if="!view.canReschedule && view.rescheduleBlockedReason && view.status !== 'CANCELLED'" class="text-xs text-muted-foreground">{{ view.rescheduleBlockedReason }}</p>
        </div>
        <template #footer>
            <template v-if="view">
                <Button v-if="view.canPay" :to="apptHref(view.identifier, 'deposit')"><Wallet /> Pay now</Button>
                <Button :variant="view.canPay ? 'outline' : 'primary'" :to="apptHref(view.identifier)">Open details</Button>
            </template>
        </template>
    </Sheet>
</template>
