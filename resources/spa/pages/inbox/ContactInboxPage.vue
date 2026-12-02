<script setup>
import { computed, ref, watch } from 'vue';
import { Inbox, Mail, Phone, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { formatPhone } from '@/lib/customer/constants';
import { useList } from '@/composables/useList';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Tooltip from '@/components/ui/Tooltip.vue';

/** Admin › Contact inbox (tattoome-next components/showcase/admin/contact-inbox.tsx): messages from the public "Contact us" form. */
const list = useList('/admin/contact', { sort: '-createdAt', filters: { userType: 'all', from: '', to: '' } });
const counts = useRequest(() => api.get('/admin/contact/counts'));
const open = ref(null);
const sheetOpen = computed({ get: () => !!open.value, set: (v) => !v && (open.value = null) });
const selected = ref([]);
const range = computed({
    get: () => ({ from: list.state.filters.from || undefined, to: list.state.filters.to || undefined }),
    set: (r) => Object.assign(list.state.filters, { from: r?.from ?? '', to: r?.to ?? '' }),
});
const f = list.state.filters;
const filtered = computed(() => !!(list.state.q || f.from || f.userType !== 'all'));
const fmtPhone = (p) => formatPhone(p) || '—';
const phoneHref = (p) => `tel:+1${String(p).replace(/\D/g, '').replace(/^1(?=\d{10}$)/, '')}`;
const typeLabel = (t) => (t === 'ARTIST' ? 'Artist' : 'Customer');
const columns = [
    { key: 'from', label: 'From', sortKey: 'fullName', primary: true },
    { key: 'phone', label: 'Phone', hideOnMobile: true },
    { key: 'type', label: 'Type' },
    { key: 'message', label: 'Message' },
    { key: 'createdAt', label: 'Received', sortKey: 'createdAt', class: 'whitespace-nowrap' },
];
function refresh() {
    list.reload();
    counts.reload();
}
function resetFilters() {
    list.state.q = '';
    Object.assign(list.state.filters, { userType: 'all', from: '', to: '' });
}
async function remove(ids) {
    const many = ids.length > 1;
    const ok = await confirmAction({ title: many ? `Delete ${ids.length} messages?` : 'Delete message?', description: "This can't be undone.", confirmLabel: 'Delete', tone: 'danger' });
    if (!ok) return;
    try {
        const r = many ? await api.post('/admin/contact/bulk-delete', { ids }) : await api.delete(`/admin/contact/${ids[0]}`);
        toast.success(r.message);
        selected.value = [];
        if (open.value && ids.includes(open.value.id)) open.value = null;
        refresh();
    } catch (e) {
        toast.error(e.message);
    }
}
watch(() => list.rows, () => (selected.value = selected.value.filter((id) => list.rows.some((r) => r.id === id))));
</script>

<template>
    <PageHeader title="Contact inbox" description="Messages sent through the public Contact us form." />
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, phone, message" />
        <Segmented
            v-model="list.state.filters.userType"
            label="Sender type"
            :options="[
                { value: 'all', label: 'All', count: counts.data.value?.all },
                { value: 'CUSTOMER', label: 'Customers', count: counts.data.value?.CUSTOMER },
                { value: 'ARTIST', label: 'Artists', count: counts.data.value?.ARTIST },
            ]"
        />
        <DateRangePicker v-model="range" placeholder="Received" />
    </ListToolbar>

    <DataTable v-model:selected="selected" :list="list" :columns="columns" selectable clickable @row-click="open = $event">
        <template #cell-from="{ row }">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ row.fullName || '—' }}</p>
                <p class="truncate text-xs text-muted-foreground">{{ row.email }}</p>
            </div>
        </template>
        <template #cell-phone="{ row }"><span class="tabular whitespace-nowrap text-muted-foreground">{{ fmtPhone(row.phone) }}</span></template>
        <template #cell-type="{ row }"><Badge :tone="row.userType === 'ARTIST' ? 'accent' : 'info'">{{ typeLabel(row.userType) }}</Badge></template>
        <template #cell-message="{ row }"><span class="line-clamp-1 max-w-md text-muted-foreground">{{ row.message }}</span></template>
        <template #cell-createdAt="{ row }">
            <Tooltip :content="fmtDateTime(row.createdAt)"><span class="text-muted-foreground">{{ fmtAgo(row.createdAt) }}</span></Tooltip>
        </template>
        <template #actions="{ row }">
            <Button variant="ghost" size="icon-sm" aria-label="Delete message" class="text-muted-foreground hover:text-danger" @click="remove([row.id])"><Trash2 /></Button>
        </template>
        <template #bulk="{ keys }">
            <Button size="sm" variant="danger" @click="remove(keys.map(Number))"><Trash2 /> Delete</Button>
        </template>
        <template #empty>
            <EmptyState :icon="Inbox" :title="filtered ? 'No messages match these filters' : 'Inbox zero'" :body="filtered ? 'Try clearing the search or date range.' : 'New contact form messages will show up here.'">
                <template v-if="filtered" #action><Button variant="outline" size="sm" @click="resetFilters">Clear filters</Button></template>
            </EmptyState>
        </template>
    </DataTable>

    <Sheet v-model:open="sheetOpen" :title="open?.fullName || 'Message'" :description="open ? `Received ${fmtDateTime(open.createdAt)}` : null">
        <div v-if="open" class="space-y-6">
            <Badge :tone="open.userType === 'ARTIST' ? 'accent' : 'info'">{{ typeLabel(open.userType) }}</Badge>
            <DescriptionList :items="[{ label: 'Name', value: open.fullName }, { label: 'I am a', value: typeLabel(open.userType) }, { label: 'Email', value: open.email }, { label: 'Phone', value: open.phone }]">
                <template #value-Email><a v-if="open.email" class="break-all text-primary hover:underline" :href="`mailto:${open.email}`">{{ open.email }}</a><span v-else>—</span></template>
                <template #value-Phone><a v-if="open.phone" class="tabular" :href="phoneHref(open.phone)">{{ fmtPhone(open.phone) }}</a><span v-else>—</span></template>
            </DescriptionList>
            <section>
                <h3 class="mb-2 text-[15px] font-semibold">Message</h3>
                <div class="rounded-xl border bg-muted/30 p-4 text-sm leading-relaxed whitespace-pre-line">{{ open.message || '—' }}</div>
            </section>
        </div>
        <template v-if="open" #footer>
            <div class="flex w-full flex-wrap items-center gap-2">
                <Button variant="ghost" size="sm" class="text-danger hover:bg-danger-soft" @click="remove([open.id])"><Trash2 /> Delete</Button>
                <div class="ml-auto flex gap-2">
                    <Button v-if="open.phone" variant="outline" size="sm" :href="phoneHref(open.phone)"><Phone /> Call</Button>
                    <Button v-if="open.email" size="sm" :href="`mailto:${open.email}?subject=${encodeURIComponent('Re: your message to TattooMe')}`"><Mail /> Reply by email</Button>
                </div>
            </div>
        </template>
    </Sheet>
</template>
