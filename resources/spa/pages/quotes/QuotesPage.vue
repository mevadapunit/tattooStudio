<script setup>
import { computed, ref, watch } from 'vue';
import { Archive, ArchiveRestore, Download, Eye, FileText, ImageIcon, MessageSquareQuote, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtDate } from '@/lib/format';
import { useLiveReload } from '@/lib/live';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { QUOTE_TABS, usePanel } from '@/lib/quotes';
import { useList } from '@/composables/useList';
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
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ConsentBadge from '@/components/quotes/ConsentBadge.vue';
import CustomerTypeBadge from '@/components/quotes/CustomerTypeBadge.vue';
import QuoteStatusBadge from '@/components/quotes/QuoteStatusBadge.vue';

/** Quote requests (artist own, sales their artists, admin all) incl. the archive view (?archived=1). */
const { base, multiArtist } = usePanel();

const list = useList('/quotes', { sort: '-createdAt', filters: { status: 'all', archived: '0', from: '', to: '', design: '', artistId: '' } });
const f = list.state.filters;
const archived = computed(() => f.archived === '1');
const counts = computed(() => list.extra.counts ?? {});
const artists = computed(() => (list.extra.artists ?? []).map((a) => ({ value: String(a.id), label: a.name })));
useLiveReload(() => list.reload());

const designs = ref([]);
async function loadDesigns() {
    const res = await api.get('/quotes/designs', { archived: archived.value ? '1' : undefined, artistId: f.artistId || undefined }).catch(() => null);
    designs.value = (res?.data ?? []).map((d) => ({ value: d, label: d }));
}
watch(() => [f.artistId, f.archived], loadDesigns, { immediate: true });

const selected = ref([]);
watch(() => f.archived, () => (selected.value = []));
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (v) => Object.assign(f, { from: v?.from ?? '', to: v?.to ?? '' }),
});
const filtered = computed(() => list.state.q || f.from || f.design || f.artistId);
function resetFilters() {
    Object.assign(f, { from: '', to: '', design: '', artistId: '' });
    list.state.q = '';
}

const columns = computed(() => [
    { key: 'customer', label: 'Customer', primary: true },
    { key: 'design', label: 'Design' },
    ...(multiArtist.value ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'status', label: 'Status', sortKey: 'status' },
    { key: 'price', label: 'Price', sortKey: 'price', align: 'right' },
    { key: 'consent', label: 'Consent', hideOnMobile: true },
    { key: 'createdAt', label: 'Requested', sortKey: 'createdAt' },
]);

async function archive(ids, value, what) {
    const name = what ?? (ids.length === 1 ? 'this quote' : `${ids.length} quotes`);
    const ok = await confirmAction(
        value
            ? { title: `Move ${name} to the archive?`, description: 'Archived quotes leave this list. You can restore them any time.', confirmLabel: 'Archive', tone: 'primary' }
            : { title: `Restore ${name}?`, description: 'Restored quotes move back to your active list.', confirmLabel: 'Restore', tone: 'primary' },
    );
    if (!ok) return;
    try {
        const res = await api.post('/quotes/archive', { ids, archived: value });
        toast.success(res.message);
        selected.value = [];
        list.reload();
    } catch (e) {
        toast.error(e.message);
    }
}
const openUrl = (url) => url && window.open(url, '_blank', 'noopener');
async function remove(q) {
    const ok = await confirmAction({
        title: 'Delete this quote?',
        description: `"${q.designName ?? 'Quote'}" from ${q.customer?.name ?? 'the customer'} will be removed permanently. Past appointments stay in your records.`,
        confirmLabel: 'Delete quote',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        toast.success((await api.delete(`/quotes/${q.id}`)).message);
        list.reload();
    } catch (e) {
        toast.error(e.message);
    }
}
const exportHref = computed(() => api.url('/quotes/export', { archived: f.archived, status: f.status, from: f.from, to: f.to, design: f.design, artistId: f.artistId, q: list.state.q.trim() }));
const heldDeposit = (q) => q.status === 'AppointmentBooked' && q.appointments?.[0]?.status === 'BOOKED_DEPOSIT_REQUIRED';
</script>

<template>
    <PageHeader
        :title="archived ? 'Quote archive' : 'Quotes'"
        :description="archived ? 'Archived quote requests. Restore to bring them back.' : multiArtist ? 'Quote requests across your artists. Price them on the artist\'s behalf when needed.' : 'Price new requests, re-quote with a discount and book them in.'"
    >
        <template #actions>
            <Button variant="outline" size="sm" :href="exportHref" download><Download /> Export</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search customer or design" />
        <DateRangePicker v-model="range" />
        <FilterSelect v-model="f.design" label="Design" :options="designs" />
        <FilterSelect v-if="multiArtist && artists.length" v-model="f.artistId" label="Artist" :options="artists" />
        <Button v-if="filtered" variant="ghost" size="sm" @click="resetFilters">Reset</Button>
        <template #actions>
            <Segmented v-model="f.archived" label="Active or archived" :options="[{ value: '0', label: 'Active' }, { value: '1', label: 'Archive' }]" />
        </template>
    </ListToolbar>

    <div class="mb-3 flex">
        <Segmented v-model="f.status" :options="QUOTE_TABS.map((t) => ({ ...t, count: counts[t.value] }))" label="Status" />
    </div>

    <DataTable v-model:selected="selected" :list="list" :columns="columns" selectable :row-to="(q) => `${base}/quotes/${q.id}`">
        <template #cell-customer="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="row.customer?.name ?? '?'" :src="row.customer?.avatarUrl" class="size-8 ring-0" />
                <div class="min-w-0">
                    <p class="flex items-center gap-1.5 truncate font-medium">{{ row.customer?.name ?? 'N/A' }} <CustomerTypeBadge v-if="row.customer" :walk-in="row.isWalkIn" /></p>
                    <p class="truncate text-xs text-muted-foreground">{{ row.customer?.email ?? '—' }}</p>
                </div>
            </div>
        </template>
        <template #cell-design="{ row }">
            <div class="min-w-0">
                <p class="line-clamp-1 max-w-56 font-medium">{{ row.designName ?? '—' }}</p>
                <p class="truncate text-xs text-muted-foreground">{{ [row.size, row.color].filter(Boolean).join(' · ') || '—' }}</p>
            </div>
        </template>
        <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist?.name ?? '—' }}</span></template>
        <template #cell-status="{ row }">
            <StatusBadge v-if="heldDeposit(row)" status="BOOKED_DEPOSIT_REQUIRED" />
            <QuoteStatusBadge v-else :status="row.status" />
        </template>
        <template #cell-price="{ row }">
            <span v-if="row.discountedPrice" class="whitespace-nowrap"><s class="mr-1 text-xs text-muted-foreground">{{ money(row.price) }}</s>{{ money(row.discountedPrice) }}</span>
            <span v-else>{{ money(row.price) }}</span>
        </template>
        <template #cell-consent="{ row }"><ConsentBadge :state="row.consent.state" /></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for quote ${row.id}`">
                <MenuItem :icon="Eye" :to="`${base}/quotes/${row.id}`">View & price</MenuItem>
                <MenuItem :icon="ImageIcon" :disabled="!row.referenceImageUrl" @select="openUrl(row.referenceImageUrl)">{{ row.referenceImageUrl ? 'View reference image' : 'No image' }}</MenuItem>
                <MenuItem v-if="row.consent.pdfUrl" :icon="FileText" @select="openUrl(row.consent.pdfUrl)">View consent PDF</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="row.isArchived ? ArchiveRestore : Archive" @select="archive([row.id], !row.isArchived, row.designName ? `“${row.designName}”` : undefined)">{{ row.isArchived ? 'Restore' : 'Move to archive' }}</MenuItem>
                <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #bulk="{ keys }">
            <Button v-if="archived" size="sm" variant="ghost" @click="archive(keys, false)"><ArchiveRestore /> Restore</Button>
            <Button v-else size="sm" variant="ghost" @click="archive(keys, true)"><Archive /> Move to archive</Button>
        </template>
        <template #empty>
            <EmptyState
                :icon="MessageSquareQuote"
                :title="archived ? 'The archive is empty' : filtered ? 'No quotes match these filters' : 'No quote requests yet'"
                :body="archived ? 'Quotes you archive land here.' : 'When customers request a quote from your profile it shows up here.'"
            />
        </template>
    </DataTable>
</template>
