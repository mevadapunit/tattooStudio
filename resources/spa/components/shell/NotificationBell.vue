<script setup>
import { ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { Bell, CheckCheck } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo } from '@/lib/format';
import { bell } from '@/lib/notifications';
import { cn } from '@/lib/utils';
import Popover from '../ui/Popover.vue';
import Skeleton from '../ui/Skeleton.vue';
import Segmented from '../data/Segmented.vue';

/**
 * Header bell (tattoome-next shell/notification-bell): unread badge, latest 8 with an
 * All / Unread toggle, mark all read, view all. The shell's <LiveUpdates> keeps the count fresh.
 */
const props = defineProps({ inbox: { type: String, required: true } });
const router = useRouter();
const open = ref(false);
const filter = ref('all');
const rows = ref(null);
const busy = ref(false);

async function load() {
    rows.value = null;
    try {
        const res = await api.get('/notifications', { pageSize: 8, unread: filter.value === 'unread' ? 1 : 0 });
        rows.value = res.data;
    } catch {
        rows.value = [];
    }
}
watch([open, filter], ([o]) => o && load());

async function pick(n) {
    if (!n.isRead) {
        n.isRead = true;
        api.post(`/notifications/${n.id}/read`).then((r) => (bell.unread = r.unread)).catch(() => {});
    }
    if (n.link) {
        open.value = false;
        router.push(n.link);
    }
}
async function readAll() {
    const count = bell.unread;
    if (!(await confirmAction({ title: `Mark ${count === 1 ? '1 notification' : `all ${count} notifications`} as read?`, description: 'They stay in your inbox but are no longer highlighted as new.', confirmLabel: 'Mark all read' }))) return;
    busy.value = true;
    try {
        await api.post('/notifications/read-all');
        bell.unread = 0;
        load();
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <Popover v-model:open="open" align="end" class="w-[min(92vw,380px)] p-0">
        <template #trigger>
            <button
                type="button"
                class="relative grid size-9 place-items-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                :aria-label="`Notifications${bell.unread ? `, ${bell.unread} unread` : ''}`"
            >
                <Bell :class="cn('size-[18px]', bell.unread > 0 && 'origin-top animate-[bell_1s_ease-in-out_1]')" />
                <span v-if="bell.unread > 0" class="tabular absolute right-1 top-1 grid h-4 min-w-4 animate-pop place-items-center rounded-full bg-danger px-1 text-[10px] font-bold leading-none text-white ring-2 ring-background">
                    {{ bell.unread > 99 ? '99+' : bell.unread }}
                </span>
            </button>
        </template>
        <div class="flex items-center justify-between gap-2 border-b px-4 py-3">
            <p class="text-sm font-semibold">Notifications</p>
            <Segmented v-model="filter" label="Show" :options="[{ value: 'all', label: 'All' }, { value: 'unread', label: 'Unread' }]" />
        </div>
        <ul class="max-h-[60vh] divide-y overflow-y-auto">
            <template v-if="rows === null">
                <li v-for="i in 4" :key="i" class="flex gap-3 px-4 py-3">
                    <Skeleton class="mt-1 size-2 rounded-full" />
                    <div class="flex-1 space-y-1.5"><Skeleton class="h-3 w-2/3" /><Skeleton class="h-2.5 w-full" /></div>
                </li>
            </template>
            <template v-else-if="rows.length">
                <li v-for="(n, i) in rows" :key="n.id" class="stagger" :style="{ '--i': i }">
                    <button type="button" :class="cn('flex w-full gap-3 px-4 py-3 text-left transition-colors hover:bg-muted/50', !n.isRead && 'bg-primary-soft/30')" @click="pick(n)">
                        <span :class="cn('mt-1.5 size-2 shrink-0 rounded-full', n.isRead ? 'bg-transparent' : 'bg-primary')" />
                        <span class="min-w-0 flex-1">
                            <span :class="cn('block text-[13px]', !n.isRead && 'font-semibold')">{{ n.title }}</span>
                            <span v-if="n.message" class="mt-0.5 line-clamp-2 block text-xs text-muted-foreground">{{ n.message }}</span>
                            <span class="mt-1 block text-[11px] text-muted-foreground/80">{{ fmtAgo(n.createdAt) }}</span>
                        </span>
                    </button>
                </li>
            </template>
            <li v-else class="flex flex-col items-center px-6 py-10 text-center">
                <span class="mb-3 grid size-10 place-items-center rounded-full bg-muted text-muted-foreground"><Bell class="size-4" /></span>
                <p class="text-sm font-medium">{{ filter === 'unread' ? "You're all caught up" : 'No notifications yet' }}</p>
                <p class="mt-0.5 text-xs text-muted-foreground">New bookings, quotes and payments show up here.</p>
            </li>
        </ul>
        <div class="flex items-center justify-between border-t px-2 py-1.5">
            <button
                type="button"
                :disabled="!bell.unread || busy"
                class="inline-flex h-8 items-center gap-1.5 rounded-md px-2 text-[13px] font-medium text-muted-foreground hover:bg-muted hover:text-foreground disabled:opacity-50"
                @click="readAll"
            >
                <CheckCheck class="size-4" /> Mark all read
            </button>
            <RouterLink :to="props.inbox" class="inline-flex h-8 items-center rounded-md px-2 text-[13px] font-medium text-primary hover:bg-primary-soft" @click="open = false">View all</RouterLink>
        </div>
    </Popover>
</template>
