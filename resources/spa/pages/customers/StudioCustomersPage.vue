<script setup>
import { computed } from 'vue';
import { Eye, Users } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import { fmtDate } from '@/lib/format';
import { formatPhone } from '@/lib/customer/constants';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import CustomerTypeBadge from '@/components/quotes/CustomerTypeBadge.vue';

/** Studio › Customers (tattoome-next bookings CustomersList): artist's converted customers or all clients; sales: their artists'. */
const multiArtist = computed(() => auth.user?.role === 'SALES' || auth.user?.role === 'ADMIN');
const list = useList('/customers', { sort: '-id', filters: { view: 'converted', walkIn: 'all', artistId: '' } });
const f = list.state.filters;
const artists = computed(() => (list.extra.artists ?? []).map((a) => ({ value: String(a.id), label: a.name })));
const fmtPhone = (p) => formatPhone(p) || '—';

const columns = computed(() => [
    { key: 'name', label: 'Customer', sortKey: 'name', primary: true },
    { key: 'phone', label: 'Phone' },
    ...(multiArtist.value
        ? [{ key: 'createdBy', label: 'Created by', hideOnMobile: true }]
        : [
              { key: 'state', label: 'State', hideOnMobile: true },
              { key: 'zip', label: 'ZIP', hideOnMobile: true },
          ]),
    { key: 'appointments', label: 'Visits', align: 'right' },
    { key: 'last', label: 'Last appointment', hideOnMobile: true },
    { key: 'convertedDate', label: 'Customer since', sortKey: 'convertedDate', hideOnMobile: true },
]);
const rowTo = (c) => `/studio/customers/${c.id}${f.artistId ? `?artistId=${f.artistId}` : ''}`;
</script>

<template>
    <PageHeader title="Customers" :description="multiArtist ? 'Customers you or your artists created or converted.' : 'Clients you\'ve converted from walk-ins and bookings.'" />
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, phone or #ID" />
        <FilterSelect
            v-model="f.walkIn"
            label="Type"
            all-value="all"
            :options="[
                { value: '1', label: 'Walk-ins' },
                { value: '0', label: 'Online customers' },
            ]"
        />
        <FilterSelect v-if="multiArtist" v-model="f.artistId" label="Artist" :options="artists" />
        <template #actions>
            <Segmented
                v-model="f.view"
                label="Customers or all clients"
                :options="[
                    { value: 'converted', label: 'Customers' },
                    { value: 'all', label: 'All clients' },
                ]"
            />
        </template>
    </ListToolbar>

    <DataTable :list="list" :columns="columns" :row-to="rowTo">
        <template #cell-name="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="row.name" :src="row.avatarUrl" class="size-8 ring-0" />
                <div class="min-w-0">
                    <p class="flex items-center gap-1.5 truncate font-medium">{{ row.name }} <CustomerTypeBadge :walk-in="row.isWalkIn" /></p>
                    <p class="truncate text-xs text-muted-foreground">{{ row.email }}</p>
                </div>
            </div>
        </template>
        <template #cell-phone="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ fmtPhone(row.phone) }}</span></template>
        <template #cell-createdBy="{ row }"><span class="text-muted-foreground">{{ row.createdBy }}</span></template>
        <template #cell-state="{ row }"><span class="text-muted-foreground">{{ row.state ?? '—' }}</span></template>
        <template #cell-zip="{ row }"><span class="tabular text-muted-foreground">{{ row.zipcode ?? '—' }}</span></template>
        <template #cell-appointments="{ row }">{{ row.appointments }}</template>
        <template #cell-last="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ row.lastAppointmentAt ? fmtDate(row.lastAppointmentAt) : '—' }}</span></template>
        <template #cell-convertedDate="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDate(row.convertedDate ?? row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.name}`">
                <MenuItem :icon="Eye" :to="`/studio/customers/${row.id}`">View profile</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState
                :icon="Users"
                :title="list.state.q ? 'No customers match your search' : 'No customers yet'"
                :body="f.view === 'converted' ? 'Walk-ins appear here once you convert them; switch to “All clients” to see everyone who quoted or booked.' : null"
            />
        </template>
    </DataTable>
</template>
