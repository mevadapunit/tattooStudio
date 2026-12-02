<script setup>
import { computed, ref } from 'vue';
import { Eye, KeyRound, Lock, LockOpen, LogIn, Pencil, Plus, Trash2, Users } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import { fmtDate } from '@/lib/format';
import { artistsBase, formatPhone } from '@/lib/artists/options';
import { deleteArtist, signInAsArtist, toggleHold } from '@/lib/artists/actions';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ExportMenu from '@/components/billing/ExportMenu.vue';
import ChangePasswordModal from '@/components/artists/ChangePasswordModal.vue';
import ArtistStatusBadge from '@/components/artists/list/ArtistStatusBadge.vue';

/** Admin › Artists and Sales › My artists (same screen; sales only get the artists they created). */
const isAdmin = computed(() => auth.user?.role === 'ADMIN');
const base = artistsBase();
const list = useList('/artists', { sort: '-createdAt', filters: { status: 'all' } });
const counts = computed(() => list.extra.counts ?? {});
const pwFor = ref(null);
const TABS = [
    { value: 'all', label: 'All' },
    { value: 'active', label: 'Active' },
    { value: 'hold', label: 'On hold' },
    { value: 'unverified', label: 'Agreement pending' },
    { value: 'blocked', label: 'Blocked' },
];

const columns = computed(() => [
    { key: 'name', label: 'Artist', sortKey: 'name', primary: true },
    { key: 'email', label: 'Email', sortKey: 'email' },
    { key: 'phone', label: 'Phone', hideOnMobile: true },
    { key: 'plan', label: 'Plan' },
    { key: 'status', label: 'Status' },
    ...(isAdmin.value ? [{ key: 'salesRep', label: 'Sales rep', hideOnMobile: true }] : []),
    { key: 'createdAt', label: 'Joined', sortKey: 'createdAt', hideOnMobile: true },
]);

async function hold(row) {
    if (await toggleHold(row)) list.reload();
}
async function remove(row) {
    if (await deleteArtist(row)) list.reload();
}
</script>

<template>
    <PageHeader title="Artists" :description="isAdmin ? 'Every artist on TattooMe.' : 'Artists you onboarded.'">
        <template #actions>
            <ExportMenu path="/artists/export" :query="list.query" />
            <Button :to="`${base}/new`"><Plus /> Create artist</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, username, phone" />
        <Segmented v-model="list.state.filters.status" :options="TABS.map((t) => ({ ...t, count: counts[t.value] }))" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="(r) => `${base}/${r.id}`">
        <template #cell-name="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="row.name" :src="row.avatarUrl" class="size-8 ring-0" />
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ row.name }}</p>
                    <p class="truncate text-xs text-muted-foreground">@{{ row.username }}</p>
                </div>
            </div>
        </template>
        <template #cell-email="{ row }"><span class="break-all text-muted-foreground">{{ row.email }}</span></template>
        <template #cell-phone="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ formatPhone(row.phone) || '—' }}</span></template>
        <template #cell-plan="{ row }"><Badge :tone="row.plan.tone">{{ row.plan.label }}</Badge></template>
        <template #cell-status="{ row }"><ArtistStatusBadge :a="row" /></template>
        <template #cell-salesRep="{ row }"><span class="text-muted-foreground">{{ row.salesRep }}</span></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.name}`">
                <MenuItem :icon="Eye" :to="`${base}/${row.id}`">View profile</MenuItem>
                <MenuItem :icon="Pencil" :to="`${base}/${row.id}/edit`">Edit</MenuItem>
                <MenuItem :icon="LogIn" :disabled="!row.isActive || row.accountHold" @select="signInAsArtist(row)">{{ row.accountHold ? 'Login as artist (on hold)' : 'Login as artist' }}</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="row.accountHold ? LockOpen : Lock" @select="hold(row)">{{ row.accountHold ? 'Release hold' : 'Put on hold' }}</MenuItem>
                <MenuItem :icon="KeyRound" @select="pwFor = row">Change password</MenuItem>
                <template v-if="isAdmin">
                    <MenuSeparator />
                    <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete artist</MenuItem>
                </template>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState :icon="Users" :title="list.state.q ? 'No artists match your search' : 'No artists here'" :body="list.state.q ? 'Try a different name, email or username.' : null" />
        </template>
    </DataTable>

    <ChangePasswordModal v-model:artist="pwFor" />
</template>
