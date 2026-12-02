<script setup>
import { computed, ref } from 'vue';
import { CalendarCheck, Eye, FileText, ImageIcon, MessageSquareQuote, Plus } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { useList } from '@/composables/useList';
import { useRequest } from '@/composables/useRequest';
import { apptHref, bookHref, quoteChip, quoteHref } from '@/lib/customer/constants';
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
import Modal from '@/components/ui/Modal.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Sheet from '@/components/ui/Sheet.vue';
import ArtistMini from '@/components/customer/ArtistMini.vue';
import CustomerStatus from '@/components/customer/CustomerStatus.vue';
import PriceTag from '@/components/customer/PriceTag.vue';
import QuoteActionButton from '@/components/customer/QuoteActionButton.vue';
import QuoteDetailBody from '@/components/customer/QuoteDetailBody.vue';

/** My quotes: book action, status, design, artist, date; status tabs, search, date range and design filters. */
const TABS = [
    { value: 'all', label: 'All' },
    { value: 'requested', label: 'Awaiting price' },
    { value: 'priced', label: 'Ready to book' },
    { value: 'booked', label: 'Booked' },
    { value: 'cancelled', label: 'Cancelled' },
];
const list = useList('/customer/quotes', { sort: '-createdAt', pageSize: 10, filters: { status: 'all', from: '', to: '', design: '' } });
const counts = useRequest(() => api.get('/customer/quotes/counts'), { initial: {} });
const designs = useRequest(() => api.get('/customer/quotes/designs'), { initial: { data: [] } });
const f = list.state.filters;
const filtered = computed(() => Boolean(list.state.q || f.from || f.to || f.design || f.status !== 'all'));
const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (r) => Object.assign(list.state.filters, { from: r?.from ?? '', to: r?.to ?? '' }),
});
const open = ref(null);
const sheetOpen = computed({ get: () => Boolean(open.value), set: (v) => !v && (open.value = null) });
const image = ref(null);
const imageOpen = computed({ get: () => Boolean(image.value), set: (v) => !v && (image.value = null) });

const columns = [
    { key: 'design', label: 'Design', sortKey: 'designName', primary: true },
    { key: 'status', label: 'Status' },
    { key: 'artist', label: 'Artist', hideOnMobile: true },
    { key: 'price', label: 'Price', align: 'right' },
    { key: 'createdAt', label: 'Requested', sortKey: 'createdAt' },
    { key: 'action', label: 'Book' },
];
const reset = () => {
    list.state.q = '';
    Object.assign(list.state.filters, { status: 'all', from: '', to: '', design: '' });
};
</script>

<template>
    <PageHeader title="My quotes" description="Every quote you've requested. Book as soon as the artist sends a price.">
        <template #actions>
            <Button to="/account/artists"><Plus /> New quote</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search design or artist" />
        <Segmented v-model="list.state.filters.status" label="Status" :options="TABS.map((t) => ({ ...t, count: counts.data.value?.[t.value] }))" />
        <DateRangePicker v-model="range" placeholder="Requested" />
        <FilterSelect v-model="list.state.filters.design" label="Design" :options="(designs.data.value?.data ?? []).map((d) => ({ value: d, label: d }))" />
        <Button v-if="filtered" variant="ghost" size="sm" @click="reset">Reset</Button>
    </ListToolbar>

    <DataTable :list="list" :columns="columns" @row-click="(q) => (open = q)">
        <template #cell-design="{ row }">
            <div class="flex min-w-0 max-w-72 items-center gap-3">
                <button v-if="row.referenceImageUrl" type="button" class="size-9 shrink-0 overflow-hidden rounded-lg border bg-muted transition-transform hover:scale-105" aria-label="View reference image" @click.stop="image = row">
                    <img :src="row.referenceImageUrl" alt="" class="size-full object-cover" />
                </button>
                <span v-else class="grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground"><MessageSquareQuote class="size-4" /></span>
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ row.designName || 'Untitled' }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ [row.size?.split(' - ')[0], row.color].filter(Boolean).join(' · ') }}</p>
                </div>
            </div>
        </template>
        <template #cell-status="{ row }"><CustomerStatus :status="quoteChip(row)" short /></template>
        <template #cell-artist="{ row }"><div class="max-w-56"><ArtistMini :artist="row.artist" /></div></template>
        <template #cell-price="{ row }"><PriceTag :price="row.price" :original="row.originalPrice" :discounted="row.discounted" /></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #cell-action="{ row }"><QuoteActionButton :q="row" /></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.designName ?? 'quote'}`">
                <MenuItem :icon="Eye" @select="open = row">Quote details</MenuItem>
                <MenuItem v-if="row.referenceImageUrl" :icon="ImageIcon" @select="image = row">View reference image</MenuItem>
                <MenuItem v-if="row.action === 'book'" :icon="CalendarCheck" :to="bookHref(row.id)">Book appointment</MenuItem>
                <MenuItem v-if="row.appointment" :icon="CalendarCheck" :to="apptHref(row.appointment.identifier)">View appointment</MenuItem>
                <MenuItem v-if="row.consentForm" :icon="FileText" :href="row.consentForm.pdfUrl">View consent form</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState :icon="MessageSquareQuote" :title="filtered ? 'No quotes match these filters' : 'No quotes yet'" :body="filtered ? 'Try clearing a filter.' : 'Find an artist you love and request your first quote.'">
                <template v-if="!filtered" #action><Button size="sm" to="/account/artists">Find an artist</Button></template>
            </EmptyState>
        </template>
    </DataTable>

    <Sheet v-model:open="sheetOpen" :title="open?.designName ?? 'Quote'" :description="open ? `Requested ${fmtDate(open.createdAt)}` : null" wide>
        <QuoteDetailBody v-if="open" :q="open" />
        <template #footer>
            <template v-if="open">
                <Button variant="outline" :to="quoteHref(open)">Open page</Button>
                <QuoteActionButton :q="open" size="md" />
            </template>
        </template>
    </Sheet>

    <Modal v-model:open="imageOpen" :title="image?.designName ?? 'Reference image'" description="Reference image you shared with the artist.">
        <img v-if="image?.referenceImageUrl" :src="image.referenceImageUrl" alt="Reference" class="max-h-[70dvh] w-full rounded-lg object-contain" />
    </Modal>
</template>
