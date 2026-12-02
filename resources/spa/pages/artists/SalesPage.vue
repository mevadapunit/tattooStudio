<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Eye, LogIn, MailPlus, Pencil, Plus, Trash2, UserCog } from 'lucide-vue-next';
import { fmtAgo, fmtDate } from '@/lib/format';
import { resendSalesInvite, signInAsSales } from '@/lib/artists/sales';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import SalesDeleteModal from '@/components/artists/list/SalesDeleteModal.vue';
import SalesSheet from '@/components/artists/list/SalesSheet.vue';

/** Admin › Sales team (tattoome-next SalesList). */
const route = useRoute();
const router = useRouter();
const list = useList('/sales', { sort: '-createdAt' });
const sheetOpen = ref(false);
const editing = ref(null);
const deleteFor = ref(null);

function openSheet(s = null) {
    editing.value = s;
    sheetOpen.value = true;
}
// ⌘K "Create" deep link (/admin/sales?new=1).
onMounted(() => {
    if (route.query.new === '1') {
        openSheet();
        router.replace({ query: { ...route.query, new: undefined } });
    }
});

const columns = [
    { key: 'name', label: 'Sales user', sortKey: 'name', primary: true },
    { key: 'email', label: 'Email', sortKey: 'email' },
    { key: 'phone', label: 'Phone', hideOnMobile: true },
    { key: 'artists', label: 'Artists', align: 'right' },
    { key: 'status', label: 'Status' },
    { key: 'lastLogin', label: 'Last sign-in', hideOnMobile: true },
    { key: 'createdAt', label: 'Added', sortKey: 'createdAt', hideOnMobile: true },
];
</script>

<template>
    <PageHeader title="Sales team" description="Sales users onboard artists and manage only the artists they create.">
        <template #actions><Button @click="openSheet()"><Plus /> Add sales user</Button></template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, username, phone" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="(s) => `/admin/sales/${s.id}`">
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
        <template #cell-phone="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ row.phoneFormatted || '—' }}</span></template>
        <template #cell-artists="{ row }"><span class="tabular font-medium">{{ row.artistCount }}</span></template>
        <template #cell-status="{ row }">
            <Badge v-if="!row.isActive" tone="danger" dot>Blocked</Badge>
            <Badge v-else-if="row.invitePending" tone="warning" dot>Invite pending</Badge>
            <Badge v-else tone="success" dot>Active</Badge>
        </template>
        <template #cell-lastLogin="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ row.lastLoginAt ? fmtAgo(row.lastLoginAt) : 'Never' }}</span></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.name}`">
                <MenuItem :icon="Eye" :to="`/admin/sales/${row.id}`">View</MenuItem>
                <MenuItem :icon="Pencil" @select="openSheet(row)">Edit</MenuItem>
                <MenuItem :icon="LogIn" :disabled="!row.isActive" @select="signInAsSales(row)">Login as sales</MenuItem>
                <MenuItem v-if="row.invitePending" :icon="MailPlus" @select="resendSalesInvite(row)">Resend set-password link</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="Trash2" tone="danger" @select="deleteFor = { id: row.id, name: row.name, artistCount: row.artistCount }">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState
                :icon="UserCog"
                :title="list.state.q ? 'No sales users match your search' : 'No sales users yet'"
                :body="list.state.q ? 'Try a different name or email.' : 'Add your first sales user to start onboarding artists.'"
            >
                <template v-if="!list.state.q" #action><Button size="sm" @click="openSheet()"><Plus /> Add sales user</Button></template>
            </EmptyState>
        </template>
    </DataTable>

    <SalesSheet v-model:open="sheetOpen" :sales="editing" @saved="list.reload()" />
    <SalesDeleteModal v-model:sales="deleteFor" @deleted="list.reload()" />
</template>
