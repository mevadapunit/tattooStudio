<script setup>
import { computed, ref, watch } from 'vue';
import { Archive, ArchiveRestore, FileText, Footprints, HandCoins, Send, Trash2, UserCheck, UserPlus } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDate } from '@/lib/format';
import { useLiveReload } from '@/lib/live';
import { toast } from '@/lib/toast';
import { usePanel } from '@/lib/quotes';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import Modal from '@/components/ui/Modal.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ApptStatusBadge from '@/components/appointments/ApptStatusBadge.vue';
import ConsentBadge from '@/components/quotes/ConsentBadge.vue';
import CustomerTypeBadge from '@/components/quotes/CustomerTypeBadge.vue';
import FunnelBar from '@/components/quotes/FunnelBar.vue';

/** Walk-ins (artist + Studio Admin; sales / admin see their artists'). `?archived=1` = archive. */
const { base, multiArtist, studioAdmin } = usePanel();

const TABS = [
    { value: 'all', label: 'All' },
    { value: 'sent', label: 'Awaiting form' },
    { value: 'submitted', label: 'Submitted' },
    { value: 'not_sent', label: 'Not sent' },
];

const list = useList('/walk-ins', { sort: '-updatedAt', filters: { status: 'all', archived: '0', from: '', to: '', artistId: '' } });
const f = list.state.filters;
const archived = computed(() => f.archived === '1');
useLiveReload(() => list.reload());
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (v) => Object.assign(f, { from: v?.from ?? '', to: v?.to ?? '' }),
});
const counts = computed(() => list.extra.counts ?? {});
const artists = computed(() => (list.extra.artists ?? []).map((a) => ({ value: String(a.id), label: a.name })));

const selected = ref([]);
watch(() => f.archived, () => (selected.value = []));

const columns = computed(() => [
    { key: 'customer', label: 'Customer', primary: true },
    { key: 'progress', label: 'Progress' },
    { key: 'consent', label: 'Consent form', hideOnMobile: true },
    ...(multiArtist.value ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'appointment', label: 'Appointment', hideOnMobile: true },
    { key: 'updatedAt', label: 'Date', sortKey: 'updatedAt' },
]);

const working = ref(false);
async function run(fn) {
    working.value = true;
    try {
        toast.success((await fn()).message);
        list.reload();
        return true;
    } catch (e) {
        toast.error(e.message);
        return false;
    } finally {
        working.value = false;
    }
}
const nameOf = (w) => w.customer?.name ?? 'the customer';

async function send(w) {
    const again = w.consentState === 'sent';
    const ok = await confirmAction({
        title: again ? `Send the consent form to ${nameOf(w)} again?` : `Send the consent form to ${nameOf(w)}?`,
        description: again ? `${w.customer?.name ?? 'The customer'} gets the same form link by email.` : `${w.customer?.name ?? 'The customer'} gets the medical & consent form link by email.`,
        confirmLabel: 'Send',
        tone: 'primary',
    });
    if (ok) await run(() => api.post(`/walk-ins/${w.id}/send`));
}
const noForm = ref(null);
async function convert(w) {
    if (!w.hasForm) {
        noForm.value = w;
        return;
    }
    const ok = await confirmAction({
        title: `Save ${w.customer?.name ?? 'this walk-in'} as a customer?`,
        description: 'They get a customer profile with the details from their consent form. Their next tattoo starts with a quote.',
        confirmLabel: 'Save as customer',
        tone: 'primary',
    });
    if (ok) await run(() => api.post(`/walk-ins/${w.id}/convert`));
}
async function sendFromWarning() {
    const w = noForm.value;
    if (await run(() => api.post(`/walk-ins/${w.id}/send`))) noForm.value = null;
}
async function archive(ids, value, what) {
    const name = what ?? (ids.length === 1 ? 'this walk-in' : `${ids.length} walk-ins`);
    const ok = await confirmAction(
        value
            ? { title: `Move ${name} to the archive?`, description: 'Archived walk-ins leave this list. You can restore them any time.', confirmLabel: 'Archive', tone: 'primary' }
            : { title: `Restore ${name}?`, description: 'Restored walk-ins move back to your active list.', confirmLabel: 'Restore', tone: 'primary' },
    );
    if (ok && (await run(() => api.post('/walk-ins/archive', { ids, archived: value })))) selected.value = [];
}
async function remove(w) {
    const ok = await confirmAction({
        title: 'Delete this walk-in?',
        description: "The walk-in record is removed. A consent form that was already submitted is kept on the client's profile.",
        confirmLabel: 'Delete',
        tone: 'danger',
    });
    if (ok) await run(() => api.delete(`/walk-ins/${w.id}`));
}
const paymentLink = (w) => ({ path: '/studio/payments/new', query: { customerId: w.customer.id, artistId: w.artist?.id, quoteId: w.id } });
</script>

<template>
    <PageHeader
        :title="archived ? 'Walk-in archive' : 'Walk-ins'"
        :description="archived ? 'Archived walk-ins. Restore, resend or delete.' : 'Someone at the counter? Start a walk-in: customer, consent form and payment in three steps.'"
    >
        <template v-if="!archived" #actions>
            <Button size="lg" title="Someone at the counter? Opens the 3-step walk-in: customer, consent form and payment." :to="`${base}/walk-ins/new`"><UserPlus /> New walk-in</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email or phone" />
        <DateRangePicker v-model="range" />
        <FilterSelect v-if="multiArtist && artists.length" v-model="f.artistId" label="Artist" :options="artists" />
        <template #actions>
            <Segmented v-model="f.archived" label="Active or archived" :options="[{ value: '0', label: 'Active' }, { value: '1', label: 'Archive' }]" />
        </template>
    </ListToolbar>

    <div class="mb-3 flex">
        <Segmented v-model="f.status" :options="TABS.map((t) => ({ ...t, count: counts[t.value] }))" label="Consent form" />
    </div>

    <DataTable v-model:selected="selected" :list="list" :columns="columns" selectable>
        <template #cell-customer="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="row.customer?.name ?? '?'" :src="row.customer?.avatarUrl" class="size-8 ring-0" />
                <div class="min-w-0">
                    <p class="flex items-center gap-1.5 truncate font-medium capitalize">{{ row.customer?.name ?? '—' }} <CustomerTypeBadge v-if="row.customer" :walk-in="!row.converted" /></p>
                    <p class="truncate text-xs text-muted-foreground">{{ row.customer?.email?.endsWith('@walk-in.invalid') ? 'No email' : row.customer?.email }}</p>
                </div>
            </div>
        </template>
        <template #cell-progress="{ row }"><FunnelBar :funnel="row.stage" /></template>
        <template #cell-consent="{ row }"><ConsentBadge :state="row.consentState" /></template>
        <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist?.name ?? '—' }}</span></template>
        <template #cell-appointment="{ row }">
            <ApptStatusBadge v-if="row.appointment" :status="row.appointment.status" />
            <span v-else class="text-muted-foreground">—</span>
        </template>
        <template #cell-updatedAt="{ row }"><span class="whitespace-nowrap text-muted-foreground" :title="fmtAgo(row.updatedAt)">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.customer?.name ?? 'walk-in'}`">
                <MenuItem v-if="row.consentState !== 'submitted' && row.customer" :icon="Send" @select="send(row)">{{ row.consentState === 'sent' ? 'Send again' : 'Send link' }}</MenuItem>
                <MenuItem v-if="row.medicalFormId && !studioAdmin" :icon="FileText" :to="`${base}/medical-forms/${row.medicalFormId}`">View submitted form</MenuItem>
                <MenuItem v-if="row.consentState === 'submitted' && row.customer && !studioAdmin && base === '/studio'" :icon="HandCoins" :to="paymentLink(row)">Take payment</MenuItem>
                <MenuItem v-if="!row.converted && row.customer" :icon="UserCheck" @select="convert(row)">Save as customer</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="row.isArchived ? ArchiveRestore : Archive" @select="archive([row.id], !row.isArchived, row.customer?.name)">{{ row.isArchived ? 'Restore' : 'Move to archive' }}</MenuItem>
                <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #bulk="{ keys }">
            <Button size="sm" variant="ghost" @click="archive(keys, !archived)"><component :is="archived ? ArchiveRestore : Archive" /> {{ archived ? 'Restore' : 'Move to archive' }}</Button>
        </template>
        <template #empty>
            <EmptyState :icon="Footprints" :title="archived ? 'The archive is empty' : 'No walk-ins yet'" :body="archived ? null : 'Use New walk-in to start with your first client.'" />
        </template>
    </DataTable>

    <Modal :open="!!noForm" title="Incomplete medical consent form" description="This customer has not filled the medical form yet. Send it first; you can save them as a customer as soon as they sign it." @update:open="(v) => !v && (noForm = null)">
        <Alert tone="warning">Saving them without the form would leave their customer profile incomplete.</Alert>
        <template #footer>
            <Button variant="outline" @click="noForm = null">Close</Button>
            <Button v-if="noForm && noForm.consentState !== 'submitted'" :loading="working" @click="sendFromWarning"><Send /> Send consent form</Button>
        </template>
    </Modal>
</template>
