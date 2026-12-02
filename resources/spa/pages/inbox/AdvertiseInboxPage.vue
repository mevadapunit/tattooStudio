<script setup>
import { computed, ref } from 'vue';
import { Check, ExternalLink, Globe, Mail, Megaphone, Phone, Trash2, X } from 'lucide-vue-next';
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
import Button from '@/components/ui/Button.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Sheet from '@/components/ui/Sheet.vue';
import StatusBadge from '@/components/public/ReviewStatusBadge.vue';

/** Admin › Advertise requests (tattoome-next components/showcase/admin/advertise-admin.tsx): approve or reject "Advertise here" requests. */
const list = useList('/admin/advertise', { sort: '-createdAt', filters: { status: 'PENDING' } });
const counts = useRequest(() => api.get('/admin/advertise/counts'));
const open = ref(null);
const sheetOpen = computed({ get: () => !!open.value, set: (v) => !v && (open.value = null) });
const zoom = ref(null);
const deciding = ref(null);
const TABS = [
    { value: 'PENDING', label: 'Pending' },
    { value: 'APPROVED', label: 'Approved' },
    { value: 'REJECTED', label: 'Rejected' },
    { value: 'all', label: 'All' },
];
const href = (u) => (!u ? null : /^https?:\/\//i.test(u) ? u : `https://${u}`);
const fmtPhone = (p) => formatPhone(p) || '—';
const phoneHref = (p) => `tel:+1${String(p).replace(/\D/g, '').replace(/^1(?=\d{10}$)/, '')}`;
const columns = [
    { key: 'company', label: 'Advertiser', sortKey: 'companyName', primary: true },
    { key: 'contact', label: 'Contact' },
    { key: 'link', label: 'Ad link', hideOnMobile: true },
    { key: 'status', label: 'Status' },
    { key: 'createdAt', label: 'Received', sortKey: 'createdAt', hideOnMobile: true },
];
function refresh() {
    list.reload();
    counts.reload();
}
async function decide(ad, approve) {
    const who = ad.companyName || ad.contactPerson;
    const ok = await confirmAction(
        approve
            ? { title: `Approve ${who}'s advertise request?`, description: 'The request is marked approved. You can reject it later if needed.', confirmLabel: 'Approve' }
            : { title: `Reject ${who}'s advertise request?`, description: 'The request is marked rejected. You can approve it later if needed.', confirmLabel: 'Reject', tone: 'danger' },
    );
    if (!ok) return;
    deciding.value = approve ? 'approve' : 'reject';
    try {
        const r = await api.post(`/admin/advertise/${ad.id}/${approve ? 'approve' : 'reject'}`);
        toast.success(r.message);
        if (open.value?.id === r.id) open.value = { ...open.value, status: r.status };
        refresh();
    } catch (e) {
        toast.error(e.message);
    } finally {
        deciding.value = null;
    }
}
async function remove(ad) {
    const ok = await confirmAction({ title: 'Delete this request?', description: 'The request and its image are removed permanently.', confirmLabel: 'Delete', tone: 'danger' });
    if (!ok) return;
    try {
        const r = await api.delete(`/admin/advertise/${ad.id}`);
        toast.success(r.message);
        if (open.value?.id === ad.id) open.value = null;
        refresh();
    } catch (e) {
        toast.error(e.message);
    }
}
</script>

<template>
    <PageHeader title="Advertise requests" description="Businesses asking to advertise on TattooMe." />
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search company, contact, email" />
        <Segmented v-model="list.state.filters.status" label="Status" :options="TABS.map((t) => ({ ...t, count: counts.data.value?.[t.value] }))" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns" clickable @row-click="open = $event">
        <template #cell-company="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <img v-if="row.imageUrl" :src="row.imageUrl" alt="" loading="lazy" class="size-10 shrink-0 rounded-md border object-cover" />
                <span v-else class="grid size-10 shrink-0 place-items-center rounded-md border bg-muted text-muted-foreground"><Megaphone class="size-4" /></span>
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ row.companyName || row.contactPerson }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ row.companyName ? row.contactPerson : 'Individual' }}</p>
                </div>
            </div>
        </template>
        <template #cell-contact="{ row }">
            <div class="min-w-0">
                <p class="truncate">{{ row.email }}</p>
                <p class="tabular truncate text-xs text-muted-foreground">{{ fmtPhone(row.phone) }}</p>
            </div>
        </template>
        <template #cell-link="{ row }">
            <a :href="href(row.link)" target="_blank" rel="noopener noreferrer" class="inline-flex max-w-48 items-center gap-1 truncate text-primary hover:underline" @click.stop>
                <span class="truncate">{{ row.link.replace(/^https?:\/\/(www\.)?/, '') }}</span><ExternalLink class="size-3 shrink-0" />
            </a>
        </template>
        <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
        <template #cell-createdAt="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtAgo(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.companyName || row.contactPerson}`">
                <MenuItem v-if="row.status !== 'APPROVED'" :icon="Check" @select="decide(row, true)">Approve</MenuItem>
                <MenuItem v-if="row.status !== 'REJECTED'" :icon="X" @select="decide(row, false)">Reject</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState :icon="Megaphone" :title="list.state.q ? 'No requests match your search' : 'No advertise requests here'" :body="list.state.q ? null : 'Requests from the public “Advertise here” form show up here.'" />
        </template>
    </DataTable>

    <Sheet v-model:open="sheetOpen" wide :title="open ? open.companyName || open.contactPerson : 'Request'" :description="open ? `Received ${fmtDateTime(open.createdAt)}` : null">
        <div v-if="open" class="space-y-6">
            <StatusBadge :status="open.status" />
            <button v-if="open.imageUrl" type="button" class="block w-full overflow-hidden rounded-xl border bg-muted/40" @click="zoom = 0">
                <img :src="open.imageUrl" alt="Ad creative" class="mx-auto max-h-80 object-contain" />
            </button>
            <section>
                <h3 class="mb-2 text-[15px] font-semibold">Description</h3>
                <p class="text-sm leading-relaxed whitespace-pre-line text-foreground/85">{{ open.description }}</p>
            </section>
            <DescriptionList
                :items="[
                    { label: 'Company', value: open.companyName },
                    { label: 'Contact person', value: open.contactPerson },
                    { label: 'Email', value: open.email },
                    { label: 'Phone', value: open.phone },
                    { label: 'Website', value: open.website },
                    { label: 'Ad link', value: open.link },
                ]"
            >
                <template #value-Email><a :href="`mailto:${open.email}`" class="inline-flex items-center gap-1 text-primary hover:underline"><Mail class="size-3.5" /> {{ open.email }}</a></template>
                <template #value-Phone><a v-if="open.phone" :href="phoneHref(open.phone)" class="tabular inline-flex items-center gap-1"><Phone class="size-3.5 text-muted-foreground" /> {{ fmtPhone(open.phone) }}</a><span v-else>—</span></template>
                <template #value-Website><a v-if="open.website" :href="href(open.website)" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 break-all text-primary hover:underline"><Globe class="size-3.5 shrink-0" /> {{ open.website }}</a><span v-else>—</span></template>
                <template #value-Ad link><a :href="href(open.link)" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 break-all text-primary hover:underline">{{ open.link }} <ExternalLink class="size-3 shrink-0" /></a></template>
            </DescriptionList>
            <Lightbox v-model:index="zoom" :images="open.imageUrl ? [open.imageUrl] : []" alt="Ad creative" />
        </div>
        <template v-if="open" #footer>
            <div class="flex w-full flex-wrap items-center gap-2">
                <Button variant="ghost" size="sm" class="text-danger hover:bg-danger-soft" @click="remove(open)"><Trash2 /> Delete</Button>
                <div class="ml-auto flex gap-2">
                    <Button v-if="open.status !== 'REJECTED'" variant="outline" size="sm" :loading="deciding === 'reject'" loading-text="Rejecting" @click="decide(open, false)"><X /> Reject</Button>
                    <Button v-if="open.status !== 'APPROVED'" size="sm" :loading="deciding === 'approve'" loading-text="Approving" @click="decide(open, true)"><Check /> Approve</Button>
                </div>
            </div>
        </template>
    </Sheet>
</template>
