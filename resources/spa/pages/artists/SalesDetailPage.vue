<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { LogIn, Mail, MailPlus, Pencil, Phone, Trash2, UserCog, UserX, Users } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtAgo, fmtDate } from '@/lib/format';
import { resendSalesInvite, signInAsSales } from '@/lib/artists/sales';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ArtistStatusBadge from '@/components/artists/list/ArtistStatusBadge.vue';
import SalesDeleteModal from '@/components/artists/list/SalesDeleteModal.vue';
import SalesSheet from '@/components/artists/list/SalesSheet.vue';
import LocalTable from '@/components/artists/detail/LocalTable.vue';

/** Admin › Sales user detail (tattoome-next SalesDetail). */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const r = useRequest(() => api.get(`/sales/${props.id}`), { deps: () => props.id });
const s = computed(() => r.data.value);
const back = { to: '/admin/sales', label: 'Sales team' };
const editOpen = ref(false);
const deleting = ref(null);
const busy = ref(null);

async function signIn() {
    busy.value = 'signin';
    await signInAsSales(s.value);
    busy.value = null;
}
async function invite() {
    busy.value = 'invite';
    await resendSalesInvite(s.value, { detail: true });
    busy.value = null;
}
const ARTIST_COLUMNS = [
    { key: 'artist', label: 'Artist', sortKey: 'name', sortValue: (a) => a.name, primary: true },
    { key: 'plan', label: 'Plan', sortKey: 'plan', sortValue: (a) => a.plan.label },
    { key: 'status', label: 'Status' },
    { key: 'added', label: 'Added', sortKey: 'added', sortValue: (a) => a.createdAt },
];
</script>

<template>
    <div v-if="r.error.value">
        <PageHeader title="Sales user" :back="back" />
        <Card>
            <EmptyState
                :icon="UserX"
                :title="r.error.value.status === 404 ? 'Sales user not found' : 'Couldn\'t load this sales user'"
                :body="r.error.value.status === 404 ? 'They may have been deleted.' : 'Please try again.'"
            />
        </Card>
    </div>

    <div v-else-if="!s" class="space-y-4">
        <Skeleton class="h-5 w-28" />
        <div class="card flex items-center gap-4 p-5">
            <Skeleton class="size-16 rounded-full" />
            <div class="space-y-2">
                <Skeleton class="h-6 w-48" />
                <Skeleton class="h-4 w-64" />
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-3"><Skeleton v-for="i in 3" :key="i" class="h-24 rounded-xl" /></div>
        <Skeleton class="h-72 rounded-xl" />
    </div>

    <div v-else class="space-y-5">
        <PageHeader title="Sales user" :back="back" />

        <Card class="animate-rise">
            <CardBody class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <UserAvatar :name="s.name" :src="s.avatarUrl" class="size-16 text-lg" />
                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-semibold tracking-tight">{{ s.name }}</h2>
                        <Badge v-if="!s.isActive" tone="danger" dot>Blocked</Badge>
                        <Badge v-else-if="s.invitePending" tone="warning" dot>Invite pending</Badge>
                        <Badge v-else tone="success" dot>Active</Badge>
                    </div>
                    <p class="text-sm text-muted-foreground">@{{ s.username }}</p>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-muted-foreground">
                        <a :href="`mailto:${s.email}`" class="inline-flex min-w-0 items-center gap-1.5 break-all hover:text-foreground"><Mail class="size-3.5 shrink-0" /> {{ s.email }}</a>
                        <a v-if="s.phoneFormatted" :href="`tel:+1${String(s.phone).replace(/\D/g, '').slice(-10)}`" class="tabular inline-flex items-center gap-1.5 hover:text-foreground"><Phone class="size-3.5" /> {{ s.phoneFormatted }}</a>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" @click="editOpen = true"><Pencil /> Edit</Button>
                    <Button variant="outline" size="sm" :loading="busy === 'signin'" :disabled="!s.isActive" @click="signIn"><LogIn /> Login as sales</Button>
                    <Button v-if="s.invitePending" variant="outline" size="sm" :loading="busy === 'invite'" loading-text="Sending" @click="invite"><MailPlus /> Resend invite</Button>
                    <Button variant="ghost" size="sm" class="text-danger hover:text-danger" @click="deleting = { id: s.id, name: s.name, artistCount: s.stats.artists }"><Trash2 /> Delete</Button>
                </div>
            </CardBody>
        </Card>

        <div class="grid gap-3 sm:grid-cols-3">
            <StatCard label="Artists onboarded" :value="s.stats.artists" :icon="Users" style="--i: 0" />
            <StatCard label="Active artists" :value="s.stats.activeArtists" hint="Not on hold or blocked" :icon="UserCog" style="--i: 1" />
            <StatCard label="Customers added" :value="s.stats.customers" :icon="Users" style="--i: 2" />
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            <Card class="lg:col-span-1">
                <CardHeader title="Details" />
                <CardBody>
                    <DescriptionList
                        :columns="1"
                        :items="[
                            { label: 'Full name', value: s.name },
                            { label: 'Username', value: `@${s.username}` },
                            { label: 'Email', value: s.email },
                            { label: 'Phone', value: s.phoneFormatted || null },
                            { label: 'Added', value: fmtDate(s.createdAt) },
                            { label: 'Last sign-in', value: s.lastLoginAt ? fmtAgo(s.lastLoginAt) : 'Never' },
                        ]"
                    />
                </CardBody>
            </Card>
            <Card class="overflow-hidden lg:col-span-2">
                <CardHeader title="Artists" :description="s.stats.artists > s.artists.length ? `Showing the ${s.artists.length} newest of ${s.stats.artists}` : 'Artists this rep onboarded'" class="border-b-0" />
                <LocalTable
                    :rows="s.artists"
                    :columns="ARTIST_COLUMNS"
                    :row-to="(a) => `/admin/artists/${a.id}`"
                    :search="s.artists.length > 5 ? (a) => `${a.name} ${a.username} ${a.email}` : null"
                    search-placeholder="Search name or email"
                    :empty="{ icon: Users, title: 'No artists yet', body: 'Artists this sales user creates will appear here.' }"
                >
                    <template #cell-artist="{ row }">
                        <span class="flex min-w-0 items-center gap-3">
                            <UserAvatar :name="row.name" :src="row.avatarUrl" class="size-9 ring-0" />
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ row.name }}</span>
                                <span class="block truncate text-xs text-muted-foreground">{{ row.email }}</span>
                            </span>
                        </span>
                    </template>
                    <template #cell-plan="{ row }"><Badge :tone="row.plan.tone">{{ row.plan.label }}</Badge></template>
                    <template #cell-status="{ row }"><ArtistStatusBadge :a="row" /></template>
                    <template #cell-added="{ row }"><span class="text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
                </LocalTable>
            </Card>
        </div>

        <SalesSheet v-model:open="editOpen" :sales="s" @saved="r.reload()" />
        <SalesDeleteModal v-model:sales="deleting" @deleted="router.push('/admin/sales')" />
    </div>
</template>
