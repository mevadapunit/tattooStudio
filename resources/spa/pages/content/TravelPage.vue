<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Lock, Pencil, Plane, Plus, Trash2, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useList } from '@/composables/useList';
import { dateRange } from '@/lib/content/conventions';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DateInput from '@/components/ui/DateInput.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import TravelFormSheet from '@/components/content/TravelFormSheet.vue';

const route = useRoute();
const router = useRouter();
const manager = computed(() => auth.user?.role !== 'ARTIST');
const list = useList('/content/travel', { sort: '-createdAt', filters: { from: '', to: '', artistId: '' } });
const restricted = computed(() => list.error?.code === 'PLAN_RESTRICTED');

const artists = ref([]);
if (manager.value) api.get('/content/travel/artists').then((r) => (artists.value = r.data)).catch(() => {});

const columns = computed(() => [
    { key: 'destinationName', label: 'Travel destination', sortKey: 'destinationName', primary: true },
    ...(manager.value ? [{ key: 'artist', label: 'Artist' }] : []),
    { key: 'startDate', label: 'Dates', sortKey: 'startDate' },
    { key: 'status', label: 'Status' },
    { key: 'banner', label: 'Profile banner', hideOnMobile: true },
]);
const days = (r) => Math.round((new Date(`${r.endDate}T00:00:00`) - new Date(`${r.startDate}T00:00:00`)) / 86400000) + 1;
const STATUS = { active: ['On the road', 'success'], upcoming: ['Upcoming', 'info'], past: ['Past', 'neutral'] };

const formOpen = ref(false);
const editing = ref(null);
function openForm(row = null) {
    editing.value = row;
    formOpen.value = true;
}
// Old Blade URLs: /travel/create → ?new=1, /travel/{encrypted}/edit → ?edit=<id>
watch(
    () => [route.query.new, route.query.edit],
    async ([isNew, edit]) => {
        if (!isNew && !edit) return;
        const { new: _n, edit: _e, ...rest } = route.query;
        router.replace({ query: rest }).catch(() => {});
        if (isNew) return openForm();
        try {
            openForm(await api.get(`/content/travel/${encodeURIComponent(edit)}`));
        } catch (e) {
            if (e.code !== 'PLAN_RESTRICTED') toast.error(e.message);
        }
    },
    { immediate: true },
);

async function remove(r) {
    if (!(await confirmAction({ title: `Delete ${r.destinationName}?`, description: "It's removed from the profile and the public travel list. This can't be undone.", confirmLabel: 'Delete', tone: 'danger' }))) return;
    try {
        const res = await api.delete(`/content/travel/${r.id}`);
        toast.success(res.message);
        list.reload();
    } catch (e) {
        toast.error(e.message);
    }
}
const hasDates = computed(() => Boolean(list.state.filters.from || list.state.filters.to));
function clearDates() {
    list.state.filters.from = '';
    list.state.filters.to = '';
}
</script>

<template>
    <PageHeader
        title="Traveling"
        :description="manager ? 'Guest spots and conventions your artists are travelling to.' : 'Guest spots and conventions. Customers can book you while you’re there.'"
    >
        <template v-if="!restricted" #actions>
            <Button @click="openForm()"><Plus /> Add travel</Button>
        </template>
    </PageHeader>

    <div v-if="restricted" class="card">
        <EmptyState :icon="Lock" title="Traveling isn’t included in your plan" :body="list.error.message">
            <template #action><Button to="/studio/subscription">View plans</Button></template>
        </EmptyState>
    </div>

    <template v-else>
        <ListToolbar>
            <SearchBox v-model="list.state.q" placeholder="Search destination, city, artist" />
            <div class="flex items-center gap-1.5">
                <DateInput v-model="list.state.filters.from" aria-label="Starting from" class="w-36" :max="list.state.filters.to || undefined" />
                <span class="text-xs text-muted-foreground">to</span>
                <DateInput v-model="list.state.filters.to" aria-label="Starting until" class="w-36" :min="list.state.filters.from || undefined" />
                <Button v-if="hasDates" variant="ghost" size="icon-sm" aria-label="Clear dates" @click="clearDates"><X /></Button>
            </div>
            <FilterSelect v-if="manager && artists.length > 1" v-model="list.state.filters.artistId" label="Artist" :options="artists.map((a) => ({ value: String(a.id), label: a.name }))" />
        </ListToolbar>

        <DataTable :list="list" :columns="columns" @row-click="openForm">
            <template #cell-destinationName="{ row }">
                <div class="flex min-w-0 cursor-pointer items-center gap-3">
                    <span :class="['grid size-9 shrink-0 place-items-center rounded-lg', row.status === 'past' ? 'bg-muted text-muted-foreground' : 'bg-primary-soft text-primary']"><Plane class="size-4" /></span>
                    <div class="min-w-0">
                        <p class="max-w-52 truncate font-medium">{{ row.destinationName }}</p>
                        <p class="max-w-52 truncate text-xs text-muted-foreground">{{ [row.city, row.state].filter(Boolean).join(', ') }}</p>
                    </div>
                </div>
            </template>
            <template #cell-artist="{ row }">
                <span v-if="row.artist" class="inline-flex items-center gap-2"><UserAvatar :name="row.artist.name" class="size-6 ring-0" /> {{ row.artist.name }}</span>
                <span v-else class="text-muted-foreground">N/A</span>
            </template>
            <template #cell-startDate="{ row }">
                <span class="tabular">{{ dateRange(row.startDate, row.endDate) }}</span>
                <span class="text-xs text-muted-foreground"> · {{ days(row) }}d</span>
            </template>
            <template #cell-status="{ row }">
                <Badge :tone="STATUS[row.status][1]" dot>{{ STATUS[row.status][0] }}</Badge>
            </template>
            <template #cell-banner="{ row }">
                <Badge v-if="row.banner === 'live'" tone="accent">Banner live</Badge>
                <Badge v-else-if="row.banner === 'scheduled'" tone="info" :title="`Goes live ${fmtDate(row.showOnDate)}`">From {{ fmtDate(row.showOnDate).replace(/, \d{4}$/, '') }}</Badge>
                <span v-else class="text-xs text-muted-foreground">—</span>
            </template>
            <template #actions="{ row }">
                <RowMenu :label="`Actions for ${row.destinationName}`">
                    <MenuItem :icon="Pencil" @select="openForm(row)">Edit</MenuItem>
                    <MenuSeparator />
                    <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
                </RowMenu>
            </template>
            <template #empty>
                <EmptyState
                    :icon="Plane"
                    :title="list.state.q || hasDates ? 'No trips match these filters' : 'No travel planned yet'"
                    body="Add guest spots and conventions so customers know where to find you."
                >
                    <template #action><Button @click="openForm()"><Plus /> Add travel</Button></template>
                </EmptyState>
            </template>
        </DataTable>
    </template>

    <TravelFormSheet v-model:open="formOpen" :row="editing" :artists="artists" @saved="list.reload()" />
</template>
