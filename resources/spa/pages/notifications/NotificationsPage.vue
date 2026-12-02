<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Bell, CheckCheck, Trash2 } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import { useLiveReload } from '@/lib/live';
import { bell } from '@/lib/notifications';
import { toast } from '@/lib/toast';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Tooltip from '@/components/ui/Tooltip.vue';

/** Full notifications inbox, shared by every panel (tattoome-next notifications/notifications-inbox). */
const router = useRouter();
const list = useList('/notifications', { sort: '-createdAt', filters: { unread: '0' } });
const selected = ref([]);
const marking = ref(false);
useLiveReload(() => list.reload());

const columns = [
    { key: 'title', label: 'Notification', primary: true },
    { key: 'createdAt', label: 'Received', sortKey: 'createdAt', class: 'w-40 whitespace-nowrap text-muted-foreground' },
];

async function open(row) {
    if (!row.isRead) {
        row.isRead = row.read = true;
        const res = await api.post(`/notifications/${row.id}/read`).catch(() => null);
        if (res) bell.unread = res.unread;
    }
    if (row.link) router.push(row.link);
}
async function readAll() {
    if (!(await confirmAction({ title: 'Mark all notifications as read?', description: 'They stay in your inbox but are no longer highlighted as new.', confirmLabel: 'Mark all read' }))) return;
    marking.value = true;
    try {
        const r = await api.post('/notifications/read-all');
        toast.success(r.updated ? `Marked ${r.updated} as read` : 'Nothing unread');
        bell.refresh();
        list.reload();
    } finally {
        marking.value = false;
    }
}
async function remove(ids) {
    const ok = await confirmAction({
        title: ids.length > 1 ? `Delete ${ids.length} notifications?` : 'Delete notification?',
        description: "This can't be undone.",
        confirmLabel: 'Delete',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        const res = await api.post('/notifications/delete', { ids });
        bell.unread = res.unread;
        toast.success('Deleted');
        selected.value = [];
        list.reload();
    } catch (e) {
        toast.error(isApiError(e) ? e.message : "Couldn't delete. Please try again.");
    }
}
</script>

<template>
    <PageHeader title="Notifications" description="Everything that happened on your account.">
        <template #actions>
            <Button variant="outline" size="sm" :loading="marking" loading-text="Marking" @click="readAll"><CheckCheck /> Mark all read</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search notifications" />
        <Segmented v-model="list.state.filters.unread" :options="[{ value: '0', label: 'All' }, { value: '1', label: 'Unread' }]" />
    </ListToolbar>

    <DataTable v-model:selected="selected" :list="list" :columns="columns" selectable clickable @row-click="open">
        <template #cell-title="{ row }">
            <div class="flex min-w-0 items-start gap-3 py-1">
                <span :class="['mt-1.5 size-2 shrink-0 rounded-full', row.isRead ? 'bg-border' : 'bg-primary']" />
                <div class="min-w-0">
                    <p :class="['truncate', !row.isRead && 'font-semibold']">{{ row.title }}</p>
                    <p v-if="row.message" class="line-clamp-1 whitespace-normal text-xs text-muted-foreground">{{ row.message }}</p>
                </div>
            </div>
        </template>
        <template #cell-createdAt="{ row }">
            <Tooltip :content="fmtDateTime(row.createdAt)"><span>{{ fmtAgo(row.createdAt) }}</span></Tooltip>
        </template>
        <template #actions="{ row }">
            <Button variant="ghost" size="icon-sm" aria-label="Delete notification" class="text-muted-foreground hover:text-danger" @click="remove([row.id])"><Trash2 /></Button>
        </template>
        <template #bulk="{ keys }">
            <Button size="sm" variant="danger" @click="remove(keys.map(Number))"><Trash2 /> Delete</Button>
        </template>
        <template #empty>
            <EmptyState :icon="Bell" :title="list.state.filters.unread === '1' ? 'You\'re all caught up' : 'No notifications yet'" body="New bookings, quotes and payments will show up here." />
        </template>
    </DataTable>
</template>
