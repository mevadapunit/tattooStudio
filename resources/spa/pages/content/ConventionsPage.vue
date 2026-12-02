<script setup>
import { computed, ref } from 'vue';
import { Check, ExternalLink, ImageOff, Pencil, Tent, X } from 'lucide-vue-next';
import { useList } from '@/composables/useList';
import { CONVENTION_TONE, dateRange, fmtPhone, place } from '@/lib/content/conventions';
import { approveConvention } from '@/lib/content/conventionActions';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import ConventionRejectModal from '@/components/content/ConventionRejectModal.vue';

const list = useList('/content/conventions', { sort: '-createdAt', filters: { status: 'Pending' } });
const counts = computed(() => list.extra.counts ?? {});
const tab = computed(() => list.state.filters.status);
const tabs = computed(() =>
    ['Pending', 'Approved', 'Rejected', 'all'].map((v) => ({ value: v, label: v === 'all' ? 'All' : v, count: counts.value[v] })),
);

const columns = computed(() => [
    { key: 'eventName', label: 'Event', sortKey: 'eventName', primary: true },
    { key: 'contact', label: 'Contact' },
    { key: 'location', label: 'Location & address', hideOnMobile: true },
    { key: 'startDate', label: 'Dates', sortKey: 'startDate' },
    tab.value === 'Rejected' ? { key: 'rejectReason', label: 'Reason' } : { key: 'status', label: 'Status' },
]);

const rejecting = ref(null);
const rejectOpen = computed({ get: () => Boolean(rejecting.value), set: (v) => !v && (rejecting.value = null) });

async function approve(c) {
    if (await approveConvention(c)) list.reload();
}
</script>

<template>
    <PageHeader title="Conventions" description="Review events submitted through the public convention form." />

    <ListToolbar>
        <Segmented v-model="list.state.filters.status" label="Status" :options="tabs" />
        <SearchBox v-model="list.state.q" placeholder="Search event, contact, city" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="(c) => `/admin/conventions/${c.id}`">
        <template #cell-eventName="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <img v-if="row.bannerUrl" :src="row.bannerUrl" alt="" loading="lazy" class="h-10 w-16 shrink-0 rounded-md border object-cover" />
                <span v-else class="grid h-10 w-16 shrink-0 place-items-center rounded-md border bg-muted text-muted-foreground"><ImageOff class="size-4" /></span>
                <div class="min-w-0">
                    <p class="max-w-48 truncate font-medium">{{ row.eventName }}</p>
                    <p class="truncate text-xs text-muted-foreground">Event ID: {{ row.eventId || 'N/A' }}</p>
                </div>
            </div>
        </template>
        <template #cell-contact="{ row }">
            <div class="min-w-0 text-right md:text-left">
                <p class="truncate">{{ row.contactPerson || 'N/A' }}</p>
                <a v-if="row.contactEmail" :href="`mailto:${row.contactEmail}`" class="block truncate text-xs text-primary hover:underline">{{ row.contactEmail }}</a>
                <p v-if="row.phoneNumber" class="tabular truncate text-xs text-muted-foreground">{{ fmtPhone(row.phoneNumber) }}</p>
            </div>
        </template>
        <template #cell-location="{ row }">
            <div class="min-w-0">
                <p class="max-w-44 truncate">{{ row.eventLocationName || 'N/A' }}</p>
                <p class="max-w-44 truncate text-xs text-muted-foreground">{{ [row.streetAddress, place(row), row.zip].filter(Boolean).join(', ') }}</p>
            </div>
        </template>
        <template #cell-startDate="{ row }"><span class="tabular">{{ dateRange(row.startDate, row.endDate) }}</span></template>
        <template #cell-status="{ row }"><Badge :tone="CONVENTION_TONE[row.status] ?? 'neutral'" dot>{{ row.status }}</Badge></template>
        <template #cell-rejectReason="{ row }"><span class="line-clamp-2 max-w-48 whitespace-normal text-danger">{{ row.rejectReason || 'No reason provided' }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.eventName}`">
                <MenuItem :icon="ExternalLink" :to="`/admin/conventions/${row.id}`">View details</MenuItem>
                <MenuItem :icon="Pencil" :to="`/admin/conventions/${row.id}/edit`">Edit</MenuItem>
                <template v-if="row.status === 'Pending'">
                    <MenuSeparator />
                    <MenuItem :icon="Check" @select="approve(row)">Approve</MenuItem>
                    <MenuItem :icon="X" tone="danger" @select="rejecting = row">Reject</MenuItem>
                </template>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState
                :icon="Tent"
                :title="list.state.q ? 'No conventions match your search' : tab === 'Pending' ? 'No pending conventions' : tab === 'all' ? 'No conventions yet' : `No ${tab.toLowerCase()} conventions`"
                :body="tab === 'Pending' && !list.state.q ? 'New submissions from the public convention form show up here.' : null"
            />
        </template>
    </DataTable>

    <ConventionRejectModal v-model:open="rejectOpen" :convention="rejecting" @done="list.reload()" />
</template>
