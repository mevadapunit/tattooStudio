<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Archive, ArchiveRestore, CalendarDays, CalendarPlus, Copy, CreditCard, Download, ExternalLink, Eye, Plus, ReceiptText, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { useList } from '@/composables/useList';
import { changes, changed, fmtRange, fmtWall, panel } from '@/lib/appointments';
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
import UserAvatar from '@/components/ui/UserAvatar.vue';
import AppointmentFormSheet from '@/components/appointments/AppointmentFormSheet.vue';
import AppointmentSheet from '@/components/appointments/AppointmentSheet.vue';
import ApptStatusBadge from '@/components/appointments/ApptStatusBadge.vue';
import MedicalCell from '@/components/appointments/MedicalCell.vue';
import CustomerTypeBadge from '@/components/quotes/CustomerTypeBadge.vue';
import { useLiveReload } from '@/lib/live';

/** /admin/appointments and /studio/appointments (artist, sales, front desk). `?archived=1` = archive. */
const p = panel();
const route = useRoute();
const router = useRouter();
const list = useList('/appointments', { sort: '-startAt', filters: { status: 'all', archived: '0', from: '', to: '', design: '', artistId: '' } });
const f = list.state.filters;
const archived = computed(() => f.archived === '1');
const counts = computed(() => list.extra.counts ?? {});

const openId = ref(route.query.open ? Number(route.query.open) || null : null);
const form = ref({ open: false, mode: 'create', sourceId: null });
const selected = ref([]);

const options = ref({ artists: [], designs: [] });
api.get('/appointments/design-names').then((d) => (options.value.designs = d)).catch(() => {});
if (p.multiArtist) api.get('/appointments/form-options').then((o) => (options.value.artists = o.artists ?? [])).catch(() => {});

watch(() => changes.n, () => list.reload());
useLiveReload(() => list.reload());
watch(() => f.archived, () => (selected.value = []));
watch(openId, (v) => router.replace({ query: { ...route.query, open: v || undefined } }).catch(() => {}));

const TABS = computed(() => [
    { value: 'all', label: 'All', count: counts.value.all },
    { value: 'upcoming', label: 'Upcoming', count: counts.value.upcoming },
    { value: 'deposit', label: 'Deposit', count: counts.value.deposit },
    { value: 'confirmed', label: 'Confirmed', count: counts.value.confirmed },
    { value: 'cancelled', label: 'Cancelled', count: counts.value.cancelled },
]);

const columns = computed(() => [
    { key: 'customer', label: 'Customer', primary: true },
    { key: 'medical', label: 'Medical', hideOnMobile: true },
    { key: 'status', label: 'Status', sortKey: 'status' },
    { key: 'when', label: 'Date', sortKey: 'startAt' },
    { key: 'designName', label: 'Design' },
    { key: 'email', label: 'Email', hideOnMobile: true },
    ...(p.multiArtist ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'totalQuote', label: 'Quoted', sortKey: 'totalQuote', align: 'right' },
]);
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (v) => Object.assign(f, { from: v?.from ?? '', to: v?.to ?? '' }),
});

const hasFilters = computed(() => Boolean(f.from || f.design || f.artistId || list.state.q));
function resetFilters() {
    Object.assign(f, { from: '', to: '', design: '', artistId: '' });
    list.state.q = '';
}


async function archiveIds(ids, value, what) {
    const name = what ?? (ids.length === 1 ? 'this appointment' : `${ids.length} appointments`);
    const ok = await confirmAction(
        value
            ? { title: `Move ${name} to the archive?`, description: 'Archived appointments leave this list and the calendar. You can restore them any time.', confirmLabel: 'Archive', tone: 'primary' }
            : { title: `Restore ${name}?`, description: 'Restored appointments move back to your active list.', confirmLabel: 'Restore', tone: 'primary' },
    );
    if (!ok) return;
    try {
        const res = await api.post('/appointments/archive', { ids, archived: value });
        toast.success(res.message);
        selected.value = [];
        changed();
    } catch (e) {
        toast.error(e.message);
    }
}
async function remove(row) {
    const ok = await confirmAction({
        title: `Delete appointment #${row.identifier}?`,
        description: "This can't be undone. Appointments with recorded payments can't be deleted — archive them instead.",
        confirmLabel: 'Delete',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        const res = await api.delete(`/appointments/${row.id}`);
        toast.success(res.message);
        changed();
    } catch (e) {
        toast.error(e.message);
    }
}

const filterQuery = computed(() => ({ archived: f.archived, status: f.status, from: f.from, to: f.to, design: f.design, artistId: f.artistId, q: list.state.q.trim() }));
const icsHref = computed(() => api.url('/appointments/export.ics', filterQuery.value));
const exportHref = computed(() => api.url('/appointments/table-export', filterQuery.value));
const canPay = (row) => !p.studioAdmin && ['CONFIRMED', 'RESCHEDULED'].includes(row.status);
const openForm = (mode, sourceId = null) => (form.value = { open: true, mode, sourceId });
</script>

<template>
    <PageHeader
        :title="archived ? 'Appointment archive' : 'Appointments'"
        :description="archived ? 'Archived appointments. Restore them to bring them back into your lists and calendar.' : p.multiArtist ? 'Appointments across your artists.' : 'Every booking, deposit and reschedule in one place.'"
    >
        <template #actions>
            <Button variant="outline" size="sm" :href="exportHref" download><Download /> Export</Button>
            <Button variant="outline" size="sm" :href="icsHref" download><Download /> Calendar (.ics)</Button>
            <Button variant="outline" size="sm" class="hidden sm:inline-flex" :to="`${p.base}/calendar`"><CalendarDays /> Calendar</Button>
            <Button size="sm" @click="openForm('create')"><Plus /> New appointment</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search customer, design or #ID" />
        <DateRangePicker v-model="range" />
        <FilterSelect v-model="f.design" label="Design" :options="options.designs.map((d) => ({ value: d, label: d }))" />
        <FilterSelect v-if="p.multiArtist" v-model="f.artistId" label="Artist" :options="options.artists.map((a) => ({ value: String(a.id), label: a.name }))" />
        <Button v-if="hasFilters" variant="ghost" size="sm" @click="resetFilters">Reset</Button>
        <template #actions>
            <Segmented v-model="f.archived" label="Active or archived" :options="[{ value: '0', label: 'Active' }, { value: '1', label: 'Archive' }]" />
        </template>
    </ListToolbar>

    <div class="mb-3 flex">
        <Segmented v-model="f.status" label="Status" :options="TABS" />
    </div>

    <DataTable v-model:selected="selected" :list="list" :columns="columns" selectable clickable @row-click="(r) => (openId = r.id)">
        <template #cell-customer="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="row.customer?.name ?? '?'" :src="row.customer?.avatarUrl" class="size-8 ring-0" />
                <div class="min-w-0">
                    <p class="flex items-center gap-1.5 truncate font-medium">{{ row.customer?.name ?? '—' }} <CustomerTypeBadge v-if="row.customer" :walk-in="row.isWalkIn" /></p>
                    <p class="tabular truncate text-xs text-muted-foreground">#{{ row.identifier }}</p>
                </div>
            </div>
        </template>
        <template #cell-status="{ row }"><ApptStatusBadge :status="row.status" /></template>
        <template #cell-when="{ row }">
            <div v-if="row.startAt" class="whitespace-nowrap">
                <p class="font-medium">{{ fmtWall(row.startAt, 'EEE, MMM d, yyyy') }}</p>
                <p class="text-xs text-muted-foreground">{{ fmtRange(row) }}</p>
            </div>
            <span v-else class="text-muted-foreground">Not scheduled</span>
        </template>
        <template #cell-designName="{ row }"><span class="line-clamp-1 max-w-48">{{ row.designName || '—' }}</span></template>
        <template #cell-email="{ row }"><span class="break-all text-muted-foreground">{{ row.customer?.email ?? '—' }}</span></template>
        <template #cell-medical="{ row }">
            <MedicalCell :submitted="row.consent.submitted" :form-id="row.consent.formId" :target="{ appointmentId: row.id }" :can-view="!p.studioAdmin" />
        </template>
        <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist?.name ?? '—' }}</span></template>
        <template #cell-totalQuote="{ row }">{{ money(row.totalQuote) }}</template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for #${row.identifier}`">
                <MenuItem :icon="Eye" @select="openId = row.id">Manage</MenuItem>
                <MenuItem :icon="ExternalLink" :to="`${p.base}/appointments/${row.id}`">Open page</MenuItem>
                <MenuItem :icon="Copy" @select="openForm('copy', row.id)">Copy appointment</MenuItem>
                <MenuItem v-if="canPay(row) && !row.payment" :icon="CreditCard" :to="`${p.base}/payments/new?appointmentId=${row.id}`">Make payment</MenuItem>
                <MenuItem v-if="canPay(row) && row.payment && row.payment.totalDue > 0" :icon="ReceiptText" :to="`${p.base}/payments/${row.payment.id}?installment=1`">Add installment</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="row.isArchived ? ArchiveRestore : Archive" @select="archiveIds([row.id], !row.isArchived, `appointment #${row.identifier}`)">{{ row.isArchived ? 'Restore' : 'Move to archive' }}</MenuItem>
                <MenuItem :icon="Trash2" tone="danger" :disabled="!!row.payment" @select="remove(row)">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #bulk="{ keys }">
            <Button v-if="archived" size="sm" variant="ghost" @click="archiveIds(keys, false)"><ArchiveRestore /> Restore</Button>
            <Button v-else size="sm" variant="ghost" @click="archiveIds(keys, true)"><Archive /> Move to archive</Button>
        </template>
        <template #empty>
            <EmptyState
                :icon="CalendarDays"
                :title="archived ? 'The archive is empty' : hasFilters ? 'No appointments match these filters' : 'No appointments yet'"
                :body="archived ? 'Appointments you archive land here.' : 'Book a customer from a priced quote, the calendar or here.'"
            >
                <template v-if="!archived" #action>
                    <Button size="sm" @click="openForm('create')"><CalendarPlus /> New appointment</Button>
                </template>
            </EmptyState>
        </template>
    </DataTable>
    <AppointmentSheet v-model:id="openId" @copy="(a) => ((openId = null), openForm('copy', a.id))" @edit="(a) => ((openId = null), openForm('edit', a.id))" />
    <AppointmentFormSheet v-model:open="form.open" :mode="form.mode" :source-id="form.sourceId" :artist-id="f.artistId ? Number(f.artistId) : null" @saved="(id) => id && (openId = id)" />
</template>
