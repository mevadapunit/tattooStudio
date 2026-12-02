<script setup>
import { computed } from 'vue';
import { AlertTriangle, Link2, Mail } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import ArtistCell from './ArtistCell.vue';
import StripeId from './StripeId.vue';
import { FAILURE_TONE } from './billing';
import { useLogOptions } from './logOptions';

/** Admin › Billing logs › Failed payments, with the failed-payment email and retry link. */
const list = useList('/billing/admin/logs/failure', { sort: '-createdAt', pageSize: 10, filters: { status: 'all', artistId: '', plan: '' } });
const f = list.state.filters;
const opts = useLogOptions();
const counts = computed(() => list.extra.counts);

const columns = [
    { key: 'artist', label: 'Artist', primary: true },
    { key: 'plan', label: 'Plan / price', sortKey: 'paymentPrice' },
    { key: 'reason', label: 'Failure' },
    { key: 'attempt', label: 'Attempt', sortKey: 'attemptNumber' },
    { key: 'retry', label: 'Retry' },
    { key: 'status', label: 'Status' },
    { key: 'stripe', label: 'Stripe', hideOnMobile: true },
    { key: 'email', label: 'Emailed', sortKey: 'createdAt', hideOnMobile: true },
];

async function send(row, kind) {
    const link = kind === 'link';
    const ok = await confirmAction({
        title: link ? 'Send a retry payment link?' : 'Send the failed-payment email?',
        description: `${row.artist.name} (${row.artist.email}) gets ${link ? 'a secure link to retry' : 'the failed-payment email for'} ${money(row.price)} (${row.planName}). A fresh 48-hour link replaces earlier ones.`,
        confirmLabel: link ? 'Send link' : 'Send email',
    });
    if (!ok) return;
    try {
        const r = await api.post(`/billing/admin/logs/failure/${row.id}/${link ? 'payment-link' : 'email'}`);
        toast.success(r.message);
        list.reload();
    } catch (e) {
        toast.error(e.message);
    }
}
</script>

<template>
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search artist" />
        <Segmented v-model="f.status" :options="['all', 'Pending', 'Retried', 'Resolved', 'Stopped'].map((s) => ({ value: s, label: s === 'all' ? 'All' : s, count: counts ? (counts[s] ?? 0) : undefined }))" />
        <FilterSelect v-model="f.artistId" label="Artist" :options="opts?.artists ?? []" />
        <FilterSelect v-model="f.plan" label="Plan" :options="(opts?.failurePlans ?? []).map((p) => ({ value: p.value, label: p.value, count: p.count }))" />
    </ListToolbar>
    <DataTable :list="list" :columns="columns">
        <template #cell-artist="{ row }"><ArtistCell :artist="row.artist" /></template>
        <template #cell-plan="{ row }">
            <span class="whitespace-nowrap"><span class="font-medium">{{ row.planName }}</span> <span class="tabular text-muted-foreground">{{ money(row.price) }}</span></span>
        </template>
        <template #cell-reason="{ row }">
            <span class="block max-w-60 whitespace-normal"><span class="font-mono text-xs font-semibold">{{ row.code }}</span> <span class="text-muted-foreground">{{ row.reason }}</span></span>
        </template>
        <template #cell-attempt="{ row }"><span class="tabular">{{ row.attempt }} / 3</span></template>
        <template #cell-retry="{ row }"><Badge :tone="row.retryAllowed ? 'success' : 'neutral'">{{ row.retryAllowed ? 'Allowed' : 'No' }}</Badge></template>
        <template #cell-status="{ row }"><Badge :tone="FAILURE_TONE[row.status] ?? 'neutral'" dot>{{ row.status }}</Badge></template>
        <template #cell-stripe="{ row }">
            <dl class="grid grid-cols-[auto_1fr] items-center gap-x-1.5 gap-y-0.5 text-[11px]">
                <dt class="text-muted-foreground">Cust</dt><dd><StripeId :id="row.stripe.customerId" /></dd>
                <dt class="text-muted-foreground">PM</dt><dd><StripeId :id="row.stripe.paymentMethodId" /></dd>
                <dt class="text-muted-foreground">PI</dt><dd><StripeId :id="row.stripe.paymentIntentId" /></dd>
                <dt class="text-muted-foreground">SI</dt><dd><StripeId :id="row.stripe.setupIntentId" /></dd>
            </dl>
        </template>
        <template #cell-email="{ row }">
            <span class="whitespace-nowrap text-xs text-muted-foreground">
                {{ row.emailSentAt ? fmtAgo(row.emailSentAt) : 'Not sent' }}
                <span class="block">failed {{ fmtDateTime(row.createdAt) }}</span>
            </span>
        </template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.artist.name}`">
                <MenuItem :icon="Mail" :disabled="!row.canSendEmail" @select="send(row, 'email')">Send failed-payment email</MenuItem>
                <MenuItem :icon="Link2" :disabled="!row.canSendLink" @select="send(row, 'link')">Send retry payment link</MenuItem>
            </RowMenu>
        </template>
        <template #empty><EmptyState :icon="AlertTriangle" title="No failed payments" body="ACH failures from Stripe will appear here." /></template>
    </DataTable>
</template>
