<script setup>
import { ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowRight, CreditCard, Mail, Phone, UserCog } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { useList } from '@/composables/useList';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import Pagination from '@/components/data/Pagination.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ExpiryText from './ExpiryText.vue';
import ManageSubscriptionSheet from './ManageSubscriptionSheet.vue';
import SubscriptionPill from './SubscriptionPill.vue';
import { formatPhone } from './billing';

/** Admin › Subscriptions › Artists: artist cards with the current plan + "Manage subscription". */
const list = useList('/billing/admin/artists', { sort: '-id', pageSize: 12, filters: { tab: 'all', plan: '' } });
const counts = ref(null);
async function loadCounts() {
    counts.value = await api.get('/billing/admin/artists/counts', { q: list.state.q || undefined }).catch(() => null);
}
loadCounts();
watch(() => list.state.q, loadCounts);
const manage = ref(null);
function saved() {
    list.reload();
    loadCounts();
}
</script>

<template>
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search name, email, username" />
        <Segmented
            v-model="list.state.filters.tab"
            :options="[
                { value: 'all', label: 'All', count: counts?.all },
                { value: 'manual', label: 'Manually assigned', count: counts?.manual },
            ]"
        />
        <FilterSelect v-model="list.state.filters.plan" label="Plan" :options="[...(counts?.plans ?? []).map((p) => ({ value: String(p.id), label: p.name })), { value: 'none', label: 'No active plan' }]" />
    </ListToolbar>

    <div v-if="list.loading" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <div v-for="i in 6" :key="i" class="card space-y-3 p-4">
            <div class="flex items-center gap-3">
                <Skeleton class="size-10 rounded-full" />
                <div class="flex-1 space-y-1.5"><Skeleton class="h-3.5 w-32" /><Skeleton class="h-3 w-20" /></div>
            </div>
            <Skeleton class="h-3 w-3/4" />
            <Skeleton class="h-8 w-full" />
        </div>
    </div>
    <div v-else-if="list.error" class="card"><LoadError :error="list.error" @retry="list.reload()" /></div>
    <div v-else-if="!list.rows.length" class="card">
        <EmptyState :icon="CreditCard" :title="list.state.q ? 'No artists match your search' : 'No artists here'" :body="list.state.filters.tab === 'manual' ? 'Plans you assign manually show up here.' : null" />
    </div>
    <div v-else :class="['transition-opacity', list.fetching && 'opacity-60']">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <div v-for="(a, i) in list.rows" :key="a.id" class="card stagger flex flex-col p-4" :style="{ '--i': i }">
                <div class="flex items-start gap-3">
                    <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-10" />
                    <div class="min-w-0 flex-1">
                        <RouterLink :to="`/admin/subscriptions/${a.id}`" class="block truncate font-semibold hover:underline">{{ a.name }}</RouterLink>
                        <p class="truncate text-xs text-muted-foreground">@{{ a.username }}</p>
                    </div>
                    <Badge :tone="a.plan.tone">{{ a.plan.label }}</Badge>
                </div>
                <div class="mt-3 space-y-1 text-[13px] text-muted-foreground">
                    <p class="flex items-center gap-1.5 truncate"><Mail class="size-3.5 shrink-0" /> <span class="truncate">{{ a.email }}</span></p>
                    <p v-if="formatPhone(a.phone)" class="tabular flex items-center gap-1.5"><Phone class="size-3.5" /> {{ formatPhone(a.phone) }}</p>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t pt-3 text-[13px]">
                    <SubscriptionPill :pill="a.pill" />
                    <Badge v-if="a.isAdminAssigned" tone="neutral"><UserCog class="size-3" /> Manual</Badge>
                    <span class="ml-auto"><ExpiryText v-if="a.pill" :date="a.expiresAt" :expired="a.expired" /><span v-else class="text-muted-foreground">—</span></span>
                </div>
                <div class="mt-3 flex gap-2">
                    <Button size="sm" class="flex-1" @click="manage = a.id">Manage subscription</Button>
                    <Button size="sm" variant="outline" :to="`/admin/subscriptions/${a.id}`" :aria-label="`Open ${a.name}`"><ArrowRight /></Button>
                </div>
            </div>
        </div>
        <div v-if="list.meta" class="card mt-3">
            <Pagination :meta="list.meta" @page="list.setPage" @page-size="list.setPageSize" />
        </div>
    </div>

    <ManageSubscriptionSheet :artist-id="manage" @close="manage = null" @saved="saved" />
</template>
