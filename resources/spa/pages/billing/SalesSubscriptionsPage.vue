<script setup>
import { ref } from 'vue';
import { CreditCard } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ExpiryText from '@/components/billing/ExpiryText.vue';
import SubscriptionPill from '@/components/billing/SubscriptionPill.vue';

/** Sales › Subscriptions: my artists' current plans and expiry (read-only). */
const list = useList('/billing/sales/artists', { sort: 'name', filters: { plan: '' } });
const counts = ref(null);
api.get('/billing/sales/artists/counts').then((r) => (counts.value = r)).catch(() => {});

const columns = [
    { key: 'name', label: 'Artist', sortKey: 'name', primary: true },
    { key: 'plan', label: 'Plan' },
    { key: 'status', label: 'Status' },
    { key: 'expires', label: 'Expiry' },
    { key: 'renew', label: 'Auto-renew', hideOnMobile: true },
];
const renew = (a) => (!a.pill || a.isAdminAssigned || a.plan.label === 'Trial' || a.plan.label === 'Limited Access' ? '—' : a.futurePaymentsStopped ? 'Stopped' : 'On');
</script>

<template>
    <PageHeader title="Subscriptions" description="Your artists' current plans and when they expire." />
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search your artists" />
        <Segmented
            v-model="list.state.filters.plan"
            :options="[
                { value: '', label: 'All', count: counts?.all },
                ...(counts?.plans ?? []).map((p) => ({ value: String(p.id), label: p.name, count: p.count })),
                { value: 'none', label: 'No plan', count: counts?.none },
            ]"
        />
    </ListToolbar>
    <DataTable :list="list" :columns="columns" :row-to="(a) => `/studio/artists/${a.id}`">
        <template #cell-name="{ row: a }">
            <div class="flex min-w-0 items-center gap-3">
                <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-8" />
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ a.name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ a.email }}</p>
                </div>
            </div>
        </template>
        <template #cell-plan="{ row: a }"><Badge :tone="a.plan.tone">{{ a.plan.label }}</Badge></template>
        <template #cell-status="{ row: a }"><SubscriptionPill :pill="a.pill" /></template>
        <template #cell-expires="{ row: a }"><ExpiryText v-if="a.pill" :date="a.expiresAt" :expired="a.expired" /><span v-else class="text-muted-foreground">—</span></template>
        <template #cell-renew="{ row: a }"><span class="text-muted-foreground">{{ renew(a) }}</span></template>
        <template #empty>
            <EmptyState :icon="CreditCard" :title="list.state.q ? 'No artists match your search' : 'No artists yet'" body="Artists you onboard appear here with their plan." />
        </template>
    </DataTable>
</template>
