<script setup>
import { ArrowRight, History } from 'lucide-vue-next';
import { fmtDate, fmtDateTime } from '@/lib/format';
import { money } from '@/lib/utils';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ArtistCell from './ArtistCell.vue';
import { ACTION_TYPES } from './billing';

/** Plans assigned by admins (admin.artist-subscriptions.logs). With `artistId`, one artist only. */
const props = defineProps({ artistId: { type: Number, default: null } });

const list = useList('/billing/admin/logs', { sort: '-createdAt', filters: { actionType: '' }, params: () => (props.artistId ? { artistId: props.artistId } : {}) });

const columns = [
    ...(props.artistId ? [] : [{ key: 'artist', label: 'Artist', primary: true }]),
    { key: 'change', label: 'Change', primary: Boolean(props.artistId) },
    { key: 'actionType', label: 'Action' },
    { key: 'expiryDate', label: 'Expiry', sortKey: 'expiryDate' },
    { key: 'duration', label: 'Duration', hideOnMobile: true },
    { key: 'notes', label: 'Notes', hideOnMobile: true },
    { key: 'createdAt', label: 'Date', sortKey: 'createdAt' },
];
</script>

<template>
    <ListToolbar>
        <SearchBox v-if="!artistId" v-model="list.state.q" placeholder="Search artist" />
        <FilterSelect v-model="list.state.filters.actionType" label="Action" :options="Object.entries(ACTION_TYPES).map(([value, a]) => ({ value, label: a.label }))" />
    </ListToolbar>
    <DataTable :list="list" :columns="columns">
        <template #cell-artist="{ row }"><ArtistCell :artist="row.artist" /></template>
        <template #cell-change="{ row }">
            <span class="whitespace-nowrap">
                <span class="text-muted-foreground">{{ row.oldPlan?.name ?? 'No plan' }}</span>
                <ArrowRight class="mx-1 inline size-3.5 text-muted-foreground" />
                <span class="font-medium">{{ row.newPlan.name }}</span>
                <span v-if="row.newPlan.price != null" class="tabular text-xs text-muted-foreground"> · {{ money(row.newPlan.price) }}</span>
            </span>
        </template>
        <template #cell-actionType="{ row }">
            <Badge :tone="ACTION_TYPES[row.actionType]?.tone ?? 'neutral'">{{ ACTION_TYPES[row.actionType]?.label ?? row.actionType }}</Badge>
        </template>
        <template #cell-expiryDate="{ row }"><span class="tabular whitespace-nowrap">{{ fmtDate(row.expiryDate) }}</span></template>
        <template #cell-duration="{ row }"><span class="text-muted-foreground">{{ row.duration }}</span></template>
        <template #cell-notes="{ row }"><span class="line-clamp-2 block max-w-64 whitespace-normal text-muted-foreground" :title="row.notes">{{ row.notes || '—' }}</span></template>
        <template #cell-createdAt="{ row }">
            <span class="whitespace-nowrap text-muted-foreground">
                {{ fmtDateTime(row.createdAt) }}
                <span class="block text-xs">by {{ row.admin }}</span>
            </span>
        </template>
        <template #empty>
            <EmptyState :icon="History" title="No manual plan changes yet" body="Plans assigned by admins are recorded here." />
        </template>
    </DataTable>
</template>
