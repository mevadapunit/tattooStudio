<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Eye, Inbox, Trash2, UserCheck, UserPlus, XCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtDate, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import RejectModal from '@/components/artists/list/RejectModal.vue';
import RequestSheet from '@/components/artists/list/RequestSheet.vue';
import RequestStatusBadge from '@/components/artists/list/RequestStatusBadge.vue';

/** Admin › Artist requests (tattoome-next ArtistRequests): "Join as an artist" inbox with approve / reject / delete. */
const route = useRoute();
const router = useRouter();
const list = useList('/artist-requests', { sort: '-createdAt', filters: { status: 'all' } });
const counts = ref({});
const openId = ref(null);
const rejectFor = ref(null);
const approving = ref(null);
const sheet = ref(null);
const TABS = [
    { value: 'all', label: 'All' },
    { value: 'new', label: 'New' },
    { value: 'approved', label: 'Approved' },
    { value: 'onboarded', label: 'Onboarded' },
    { value: 'rejected', label: 'Rejected' },
];

async function loadCounts() {
    try {
        counts.value = await api.get('/artist-requests/counts');
    } catch {}
}
loadCounts();
function refresh() {
    list.reload();
    loadCounts();
    sheet.value?.reload();
}

// ?request=<id> opens one (old links redirect here).
watch(() => route.query.request, (id) => id && (openId.value = Number(id)), { immediate: true });
watch(openId, (v) => v == null && route.query.request && router.replace({ query: { ...route.query, request: undefined } }));

async function approve(r) {
    // Already approved: this only reopens the create-account step, so no need to ask.
    if (r.status !== 'approved' && !(await confirmAction({ title: `Approve ${r.firstName} ${r.lastName}?`, description: `${r.email} gets an email saying they're approved, and you go on to create their artist account.`, confirmLabel: 'Approve', tone: 'primary' }))) return;
    approving.value = r.id;
    try {
        const res = await api.post(`/artist-requests/${r.id}/approve`);
        toast.success(res.message);
        refresh();
        router.push(res.createUrl);
    } catch (e) {
        toast.error(e.message);
    } finally {
        approving.value = null;
    }
}
async function remove(r) {
    if (!(await confirmAction({ title: `Delete ${r.name}?`, description: 'The request is removed permanently. The requester is not notified.', confirmLabel: 'Delete request', tone: 'danger' }))) return;
    try {
        const res = await api.delete(`/artist-requests/${r.id}`);
        toast.success(res.message);
        if (openId.value === r.id) openId.value = null;
        refresh();
    } catch (e) {
        toast.error(e.message);
    }
}

const columns = [
    { key: 'name', label: 'Requester', sortKey: 'name', primary: true },
    { key: 'email', label: 'Email', sortKey: 'email' },
    { key: 'phone', label: 'Phone', hideOnMobile: true },
    { key: 'status', label: 'Status' },
    { key: 'createdAt', label: 'Submitted', sortKey: 'createdAt', hideOnMobile: true },
];
const emptyTitle = computed(() => (list.state.q ? 'No requests match your search' : list.state.filters.status === 'all' ? 'No artist requests yet' : 'Nothing here'));
</script>

<template>
    <PageHeader title="Artist requests" description="People who asked to join TattooMe as an artist. Approve to create their account, or reject with a note." />

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, username, phone" />
        <Segmented v-model="list.state.filters.status" :options="TABS.map((t) => ({ ...t, count: counts[t.value] }))" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns" clickable @row-click="(r) => (openId = r.id)">
        <template #cell-name="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="row.name" class="size-8 ring-0" />
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ row.name }}</p>
                    <p class="truncate text-xs text-muted-foreground">@{{ row.username }}</p>
                </div>
            </div>
        </template>
        <template #cell-email="{ row }"><span class="break-all text-muted-foreground">{{ row.email }}</span></template>
        <template #cell-phone="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ row.phoneFormatted || row.phone }}</span></template>
        <template #cell-status="{ row }"><RequestStatusBadge :status="row.status" /></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground" :title="fmtDateTime(row.createdAt)">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.name}`">
                <MenuItem :icon="Eye" @select="openId = row.id">View details</MenuItem>
                <MenuItem v-if="row.status === 'onboarded' && row.artistId" :icon="UserCheck" :to="`/admin/artists/${row.artistId}`">View artist</MenuItem>
                <template v-else>
                    <MenuItem :icon="UserPlus" :disabled="approving === row.id" @select="approve(row)">{{ row.status === 'approved' ? 'Create account' : 'Approve & create account' }}</MenuItem>
                    <MenuItem v-if="row.status !== 'rejected'" :icon="XCircle" @select="rejectFor = row">Reject</MenuItem>
                </template>
                <MenuSeparator />
                <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState :icon="Inbox" :title="emptyTitle" :body="list.state.filters.status === 'all' && !list.state.q ? 'Requests from the “Join as an artist” form will appear here.' : null" />
        </template>
    </DataTable>

    <RequestSheet
        ref="sheet"
        v-model:id="openId"
        :approving="approving"
        @approve="(r) => (r.status === 'approved' ? router.push(`/admin/artists/new?request=${r.id}`) : approve(r))"
        @reject="(r) => (rejectFor = r)"
        @delete="remove"
    />
    <RejectModal v-model:request="rejectFor" @done="refresh" />
</template>
