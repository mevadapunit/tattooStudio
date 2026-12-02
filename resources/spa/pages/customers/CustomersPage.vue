<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Eye, MailPlus, Pencil, Plus, Trash2, UserCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { createdByLabel } from '@/lib/customers';
import { useList } from '@/composables/useList';
import { useRequest } from '@/composables/useRequest';
import ExportMenu from '@/components/billing/ExportMenu.vue';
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
import CustomerSheet from '@/components/customers/CustomerSheet.vue';
import { deleteCustomer, inviteCustomer } from '@/components/customers/actions';

/** Admin › Customers (tattoome-next CustomersList). `walkInsOnly` = Admin › Walk-in customers. */
const props = defineProps({ walkInsOnly: Boolean });
const route = useRoute();
const router = useRouter();
const base = '/admin/customers';

const list = useList('/admin/customers', { sort: '-createdAt', filters: { type: props.walkInsOnly ? 'walkin' : 'all' } });
const counts = useRequest(() => api.get('/admin/customers/counts'));
const exportQuery = computed(() => ({ q: list.state.q || undefined, type: list.state.filters.type, sort: list.state.sort }));

const sheetOpen = ref(false);
const editing = ref(null);

onMounted(() => {
    if (route.query.new === '1') {
        openAdd();
        const { new: _n, ...rest } = route.query;
        router.replace({ query: rest }).catch(() => {});
    }
});

const columns = [
    { key: 'name', label: 'Customer', sortKey: 'name', primary: true },
    { key: 'email', label: 'Email', sortKey: 'email' },
    { key: 'phoneFormatted', label: 'Phone', hideOnMobile: true },
    { key: 'createdBy', label: 'Created by', hideOnMobile: true },
    { key: 'createdAt', label: 'Added', sortKey: 'createdAt', hideOnMobile: true },
];
const tabs = computed(() => [
    { value: 'all', label: 'All', count: counts.data.value?.all },
    { value: 'registered', label: 'Registered', count: counts.data.value?.registered },
    { value: 'walkin', label: 'Walk-in', count: counts.data.value?.walkin },
]);

function refresh() {
    list.reload();
    counts.reload();
}
function openAdd() {
    editing.value = null;
    sheetOpen.value = true;
}
async function openEdit(c) {
    try {
        editing.value = await api.get(`/admin/customers/${c.id}`);
        sheetOpen.value = true;
    } catch (e) {
        toast.error(e.message);
    }
}
async function remove(c) {
    if (await deleteCustomer(c)) refresh();
}
</script>

<template>
    <PageHeader
        :title="walkInsOnly ? 'Walk-in customers' : 'Customers'"
        :description="walkInsOnly ? 'Customers added at the counter by an artist or the front desk.' : 'Every customer on TattooMe.'"
    >
        <template #actions>
            <ExportMenu path="/admin/customers/export" :query="exportQuery" />
            <Button @click="openAdd"><Plus /> Add customer</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, username, phone" />
        <Segmented v-if="!walkInsOnly" v-model="list.state.filters.type" label="Customer type" :options="tabs" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="(c) => `${base}/${c.id}`">
        <template #cell-name="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="row.name ?? ''" :src="row.avatarUrl" class="size-8 ring-0" />
                <div class="min-w-0">
                    <p class="flex min-w-0 items-center gap-2">
                        <span class="truncate font-medium">{{ row.name }}</span>
                        <Badge v-if="row.isWalkIn" tone="success" class="shrink-0">Walk-in</Badge>
                    </p>
                    <p class="truncate text-xs text-muted-foreground">@{{ row.username }}</p>
                </div>
            </div>
        </template>
        <template #cell-email="{ row }"><span class="break-all text-muted-foreground">{{ row.email }}</span></template>
        <template #cell-phoneFormatted="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ row.phoneFormatted || '—' }}</span></template>
        <template #cell-createdBy="{ row }"><span class="text-muted-foreground">{{ createdByLabel(row) }}</span></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.name}`">
                <MenuItem :icon="Eye" :to="`${base}/${row.id}`">View profile</MenuItem>
                <MenuItem :icon="Pencil" @select="openEdit(row)">Edit</MenuItem>
                <MenuItem :icon="MailPlus" @select="inviteCustomer(row)">{{ row.emailVerified ? 'Send password link' : 'Resend invite' }}</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete customer</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState
                :icon="UserCircle"
                :title="list.state.q ? 'No customers match your search' : 'No customers yet'"
                :body="list.state.q ? 'Try a different name, email or phone.' : 'Add a customer to send them a sign-in invite.'"
            >
                <template v-if="!list.state.q" #action>
                    <Button size="sm" @click="openAdd"><Plus /> Add customer</Button>
                </template>
            </EmptyState>
        </template>
    </DataTable>

    <CustomerSheet v-model:open="sheetOpen" :customer="editing" @saved="refresh" />
</template>
