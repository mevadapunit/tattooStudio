<script setup>
import { computed, ref } from 'vue';
import { formatDistanceToNowStrict } from 'date-fns';
import { Laptop, LogOut, Smartphone } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { describeAgent } from '@/lib/auth/index';
import { confirmAction } from '@/lib/confirm';
import { fmtDateTime } from '@/lib/format';
import { useList } from '@/composables/useList';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import SearchBox from '@/components/data/SearchBox.vue';

/** Every device signed in to this account (tattoome-next security-settings.tsx › SignedInDevices). */
const list = useList('/auth/sessions', { sort: '-lastUsedAt', pageSize: 10, filters: { device: '' } });
const selected = ref(new Set());
const busyId = ref(null);
const columns = [
    { key: 'select', label: '', class: 'w-10', hideOnMobile: true },
    { key: 'device', label: 'Device', primary: true },
    { key: 'ip', label: 'IP address', sortKey: 'ip' },
    { key: 'signedIn', label: 'Signed in' },
    { key: 'lastUsed', label: 'Last active', sortKey: 'lastUsedAt' },
    { key: 'expires', label: 'Expires', sortKey: 'expiresAt', hideOnMobile: true },
];
const others = computed(() => (list.meta?.total ?? 0) - (list.rows.some((s) => s.current) ? 1 : 0));
const ago = (s) => (s === null || s === undefined ? '' : formatDistanceToNowStrict(new Date(Date.now() - s * 1000), { addSuffix: true }));

function toggle(id) {
    const next = new Set(selected.value);
    next.has(id) ? next.delete(id) : next.add(id);
    selected.value = next;
}

async function revoke(body) {
    try {
        const r = await api.post('/auth/sessions/revoke', body);
        toast.success(r.count === 1 ? '1 device signed out' : r.count ? `${r.count} devices signed out` : 'No other devices to sign out');
        selected.value = new Set();
        await list.reload();
    } catch (e) {
        toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
    }
}
async function signOutOne(s) {
    const d = describeAgent(s.userAgent);
    if (!(await confirmAction({ title: `Sign out ${d.label}?`, description: 'That device will need to sign in again. You stay signed in here.', confirmLabel: 'Sign out', tone: 'danger' }))) return;
    busyId.value = s.id;
    await revoke({ ids: [s.id] });
    busyId.value = null;
}
async function signOutSelected() {
    const n = selected.value.size;
    if (!(await confirmAction({ title: `Sign out ${n === 1 ? 'this device' : `${n} devices`}?`, description: 'They will need to sign in again. You stay signed in here.', confirmLabel: 'Sign out', tone: 'danger' }))) return;
    await revoke({ ids: [...selected.value] });
}
async function signOutAll() {
    const n = others.value;
    if (!(await confirmAction({ title: 'Sign out all other devices?', description: `Every device except this one${n > 0 ? ` (${n})` : ''} will need to sign in again.`, confirmLabel: 'Sign out', tone: 'danger' }))) return;
    await revoke({ all: true });
}
</script>

<template>
    <section>
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-[15px] font-semibold">Where you're signed in</h2>
                <p class="mt-1 text-sm text-muted-foreground">Sign out of any device you don't recognise.</p>
            </div>
        </div>
        <ListToolbar>
            <SearchBox v-model="list.state.q" placeholder="Search browser, system or IP" />
            <FilterSelect v-model="list.state.filters.device" label="Device" :options="[{ value: 'desktop', label: 'Computers' }, { value: 'mobile', label: 'Phones & tablets' }]" />
            <template #actions>
                <Button v-if="selected.size" size="sm" variant="danger" @click="signOutSelected"><LogOut /> Sign out ({{ selected.size }})</Button>
                <Button variant="outline" size="sm" :disabled="!list.meta || (list.meta.total <= 1 && !list.state.q && !list.state.filters.device)" @click="signOutAll">
                    <LogOut /> Sign out all other devices
                </Button>
            </template>
        </ListToolbar>
        <DataTable :list="list" :columns="columns">
            <template #cell-select="{ row }">
                <span v-if="row.current" aria-hidden="true">&nbsp;</span>
                <input
                    v-else
                    type="checkbox"
                    class="size-4 rounded border-input accent-[var(--primary)]"
                    :checked="selected.has(row.id)"
                    :aria-label="`Select ${describeAgent(row.userAgent).label}`"
                    @change="toggle(row.id)"
                />
            </template>
            <template #cell-device="{ row }">
                <span class="flex min-w-0 items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground">
                        <Smartphone v-if="describeAgent(row.userAgent).mobile" class="size-[18px]" />
                        <Laptop v-else class="size-[18px]" />
                    </span>
                    <span class="min-w-0">
                        <span class="flex flex-wrap items-center gap-1.5 font-medium">
                            {{ describeAgent(row.userAgent).label }}
                            <Badge v-if="row.current" tone="success">This device</Badge>
                            <Badge v-if="row.loginAs" tone="warning">Login as</Badge>
                            <Badge v-if="row.studioAdmin">Studio Admin</Badge>
                        </span>
                        <span class="block text-xs text-muted-foreground">{{ row.remembered ? 'Remembered' : 'Until the browser closes' }}</span>
                    </span>
                </span>
            </template>
            <template #cell-ip="{ row }"><span class="tabular text-muted-foreground">{{ row.ip ?? 'Unknown' }}</span></template>
            <template #cell-signedIn="{ row }"><span class="tabular whitespace-nowrap">{{ fmtDateTime(row.signedInAt) }}</span></template>
            <template #cell-lastUsed="{ row }">
                <span class="block whitespace-nowrap">
                    <span class="tabular">{{ fmtDateTime(row.lastUsedAt) }}</span>
                    <span class="block text-xs text-muted-foreground">{{ ago(row.lastUsedAgo) }}</span>
                </span>
            </template>
            <template #cell-expires="{ row }"><span class="tabular whitespace-nowrap">{{ fmtDateTime(row.expiresAt) }}</span></template>
            <template #actions="{ row }">
                <Button v-if="!row.current" variant="outline" size="sm" :loading="busyId === row.id" loading-text="Signing out" @click="signOutOne(row)"><LogOut /> Sign out</Button>
            </template>
            <template #empty><EmptyState :icon="Laptop" title="No devices match" body="Try another search or clear the filter." /></template>
        </DataTable>
    </section>
</template>
