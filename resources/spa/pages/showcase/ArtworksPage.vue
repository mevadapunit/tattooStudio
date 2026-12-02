<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Eye, Heart, Images, LayoutGrid, List, Lock, MessageCircle, Pencil, Plus, Trash2, TriangleAlert } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Pagination from '@/components/data/Pagination.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import ArtistCell from '@/components/showcase/ArtistCell.vue';
import ArtworkDetailSheet from '@/components/showcase/ArtworkDetailSheet.vue';
import ArtworkFormSheet from '@/components/showcase/ArtworkFormSheet.vue';
import SocialStatus from '@/components/showcase/SocialStatus.vue';
import { isManager, loadOptions, options, toOptions } from '@/lib/showcase/options';

const route = useRoute();
const router = useRouter();
const list = useList('/showcase/artworks', {
    sort: '-createdAt',
    filters: { visibility: 'all', social: '', artistId: '', styleId: '', subjectId: '', placementId: '' },
});
const counts = computed(() => list.extra.counts ?? {});
const f = list.state.filters;
const filtered = computed(() => !!(list.state.q || f.visibility !== 'all' || f.social || f.artistId || f.styleId || f.subjectId || f.placementId));

const VIEW_KEY = 'tm:artworks:view';
const view = ref('grid');
try {
    if (['grid', 'list'].includes(localStorage.getItem(VIEW_KEY))) view.value = localStorage.getItem(VIEW_KEY);
} catch {
    /* storage unavailable */
}
function setView(v) {
    view.value = v;
    try {
        localStorage.setItem(VIEW_KEY, v);
    } catch {
        /* ignore */
    }
}

const openId = ref(null);
const form = ref({ open: false, artwork: null, paymentId: null });

onMounted(() => {
    loadOptions();
    // Blade links: ?new=1 (Add artwork) and ?payment_id= / ?paymentId= (upload from a payment).
    const { new: isNew, paymentId, payment_id: paymentEnc, ...rest } = route.query;
    if (isNew === '1' || paymentId || paymentEnc) {
        form.value = { open: true, artwork: null, paymentId: paymentId || paymentEnc || null };
        router.replace({ query: rest }).catch(() => {});
    }
});

function upload() {
    form.value = { open: true, artwork: null, paymentId: null };
}
async function edit(row) {
    try {
        const a = row.social ? row : await api.get(`/showcase/artworks/${row.id}`);
        openId.value = null;
        form.value = { open: true, artwork: a, paymentId: null };
    } catch (e) {
        toast.error(e.message);
    }
}
async function remove(a) {
    if (!(await confirmAction({ title: `Delete ${a.title}?`, description: 'This action cannot be undone. Its likes, views and comments go with it.', confirmLabel: 'Delete artwork', tone: 'danger' }))) return;
    try {
        const r = await api.delete(`/showcase/artworks/${a.id}`);
        toast.success(r.message);
        if (openId.value === a.id) openId.value = null;
        list.reload();
    } catch (e) {
        toast.error(e.message);
    }
}
function saved() {
    list.reload();
}

const failed = (a) => a.social.facebook.status === 'failed' || a.social.instagram.status === 'failed';
const columns = computed(() => [
    { key: 'title', label: 'Artwork', sortKey: 'title', primary: true },
    ...(isManager.value ? [{ key: 'artist', label: 'Artist' }] : []),
    { key: 'customer', label: 'Customer', hideOnMobile: true },
    { key: 'visibility', label: 'Visibility', hideOnMobile: true },
    { key: 'meta', label: 'Meta' },
    { key: 'engagement', label: 'Engagement', hideOnMobile: true },
    { key: 'createdAt', label: 'Uploaded', sortKey: 'createdAt', hideOnMobile: true },
]);
const socialOptions = computed(() => [
    { value: 'posted', label: `Published${counts.value.posted != null ? ` (${counts.value.posted})` : ''}` },
    { value: 'failed', label: `Failed${counts.value.failed != null ? ` (${counts.value.failed})` : ''}` },
    { value: 'none', label: 'Not published' },
]);
</script>

<template>
    <PageHeader title="Artworks" :description="isManager ? 'Finished pieces across your artists, with their Meta posting status.' : 'Your gallery of finished pieces.'">
        <template #meta><Badge v-if="counts.all != null" class="tabular">{{ counts.all }}</Badge></template>
        <template #actions><Button @click="upload"><Plus /> Upload artwork</Button></template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" :placeholder="isManager ? 'Search title, customer or artist' : 'Search title or customer'" />
        <Segmented
            v-model="list.state.filters.visibility"
            label="Visibility"
            :options="[
                { value: 'all', label: 'All', count: counts.all },
                { value: 'public', label: 'Public', count: counts.public },
                { value: 'private', label: 'Customer only', count: counts.private },
            ]"
        />
        <FilterSelect v-if="isManager" v-model="list.state.filters.artistId" label="Artist" :options="toOptions(options.artists, 'name')" />
        <FilterSelect v-model="list.state.filters.styleId" label="Style" :options="toOptions(options.styles)" />
        <FilterSelect v-model="list.state.filters.subjectId" label="Subject" :options="toOptions(options.subjects)" />
        <FilterSelect v-model="list.state.filters.placementId" label="Placement" :options="toOptions(options.placements)" />
        <FilterSelect v-model="list.state.filters.social" label="Meta" :options="socialOptions" />
        <template #actions>
            <div class="inline-flex rounded-lg bg-muted p-0.5" role="group" aria-label="View">
                <Tooltip v-for="v in ['grid', 'list']" :key="v" :content="v === 'grid' ? 'Grid' : 'List'">
                    <button
                        type="button"
                        :aria-pressed="view === v"
                        :aria-label="v === 'grid' ? 'Grid view' : 'List view'"
                        :class="['grid size-7 place-items-center rounded-md text-muted-foreground transition-all', view === v && 'bg-card text-foreground shadow-sm']"
                        @click="setView(v)"
                    >
                        <LayoutGrid v-if="v === 'grid'" class="size-4" />
                        <List v-else class="size-4" />
                    </button>
                </Tooltip>
            </div>
        </template>
    </ListToolbar>

    <!-- Grid -->
    <template v-if="view === 'grid'">
        <div v-if="list.loading" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5" aria-busy="true">
            <div v-for="i in 10" :key="i" class="space-y-2" :style="{ opacity: 1 - i * 0.06 }">
                <Skeleton class="aspect-square w-full rounded-xl" />
                <Skeleton class="h-3 w-2/3" />
            </div>
        </div>
        <div v-else-if="list.error" class="card"><LoadError :error="list.error" @retry="list.reload()" /></div>
        <div v-else-if="!list.rows.length" class="card">
            <EmptyState :icon="Images" :title="filtered ? 'No artworks match these filters' : 'No artworks yet'" :body="filtered ? 'Try clearing a filter or searching for something else.' : 'Upload finished pieces to build the gallery customers see.'" />
        </div>
        <div v-else :class="['transition-opacity duration-200', list.fetching && 'opacity-60']">
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                <li v-for="(a, i) in list.rows" :key="a.id" class="stagger group min-w-0" :style="{ '--i': i }">
                    <div class="relative overflow-hidden rounded-xl border bg-muted shadow-sm transition-shadow duration-300 group-hover:shadow-md">
                        <button type="button" class="block aspect-square w-full" :aria-label="`Open ${a.title}`" @click="openId = a.id">
                            <img v-if="a.imageUrl" :src="a.imageUrl" :alt="a.title" loading="lazy" class="size-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" />
                            <span v-else class="grid size-full place-items-center text-muted-foreground"><Images class="size-6" /></span>
                            <span class="pointer-events-none absolute inset-x-0 bottom-0 flex items-center gap-3 bg-gradient-to-t from-black/70 via-black/30 to-transparent px-3 pb-2.5 pt-8 text-xs font-medium text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100 max-md:opacity-100">
                                <span class="tabular flex items-center gap-1"><Heart class="size-3.5" />{{ a.counts.likes }}</span>
                                <span class="tabular flex items-center gap-1"><MessageCircle class="size-3.5" />{{ a.counts.comments }}</span>
                                <span class="tabular flex items-center gap-1"><Eye class="size-3.5" />{{ a.counts.views }}</span>
                            </span>
                        </button>
                        <div class="pointer-events-none absolute left-2 top-2 flex flex-wrap gap-1">
                            <span v-if="a.isPrivate" class="inline-flex items-center gap-1 rounded-md bg-black/55 px-1.5 py-0.5 text-[11px] font-medium text-white backdrop-blur"><Lock class="size-3" /> Private</span>
                            <span v-if="failed(a)" class="rounded-md bg-danger px-1.5 py-0.5 text-[11px] font-medium text-white">Meta failed</span>
                        </div>
                        <div class="absolute right-1.5 top-1.5 rounded-lg bg-card/90 opacity-0 backdrop-blur transition-opacity focus-within:opacity-100 group-hover:opacity-100 max-md:opacity-100">
                            <RowMenu :label="`Actions for ${a.title}`">
                                <MenuItem :icon="Eye" @select="openId = a.id">View details</MenuItem>
                                <MenuItem v-if="failed(a)" :icon="TriangleAlert" @select="openId = a.id">View Meta errors</MenuItem>
                                <MenuItem :icon="Pencil" @select="edit(a)">Edit</MenuItem>
                                <MenuSeparator />
                                <MenuItem :icon="Trash2" tone="danger" @select="remove(a)">Delete</MenuItem>
                            </RowMenu>
                        </div>
                    </div>
                    <div class="mt-2 min-w-0 px-0.5">
                        <p class="truncate text-[13px] font-medium">{{ a.title }}</p>
                        <p class="truncate text-xs text-muted-foreground">
                            <template v-if="isManager">{{ a.artist?.name }} · </template>{{ a.style?.title }} · {{ fmtDate(a.createdAt) }}
                        </p>
                    </div>
                </li>
            </ul>
            <div v-if="list.meta && list.meta.total > 0" class="card mt-4 overflow-hidden">
                <Pagination :meta="list.meta" @page="list.setPage" @page-size="list.setPageSize" />
            </div>
        </div>
    </template>

    <!-- List -->
    <DataTable v-else :list="list" :columns="columns" @row-click="(a) => (openId = a.id)">
        <template #cell-title="{ row }">
            <div class="flex min-w-0 items-center gap-3">
                <img v-if="row.imageUrl" :src="row.imageUrl" alt="" loading="lazy" class="size-11 shrink-0 rounded-lg border bg-muted object-cover" />
                <span v-else class="grid size-11 shrink-0 place-items-center rounded-lg border bg-muted text-muted-foreground"><Images class="size-4" /></span>
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ row.title }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ row.style?.title }} · {{ row.placement?.title }}</p>
                </div>
            </div>
        </template>
        <template #cell-artist="{ row }"><ArtistCell :artist="row.artist" /></template>
        <template #cell-customer="{ row }"><span class="text-muted-foreground">{{ row.customer?.name ?? '—' }}</span></template>
        <template #cell-visibility="{ row }">
            <Badge v-if="row.isPrivate" tone="warning"><Lock class="size-3" /> Customer only</Badge>
            <Badge v-else tone="success">Public</Badge>
        </template>
        <template #cell-meta="{ row }"><SocialStatus :social="row.social" /></template>
        <template #cell-engagement="{ row }">
            <span class="tabular flex items-center gap-3 text-xs text-muted-foreground">
                <span class="flex items-center gap-1"><Heart class="size-3.5" />{{ row.counts.likes }}</span>
                <span class="flex items-center gap-1"><MessageCircle class="size-3.5" />{{ row.counts.comments }}</span>
                <span class="flex items-center gap-1"><Eye class="size-3.5" />{{ row.counts.views }}</span>
            </span>
        </template>
        <template #cell-createdAt="{ row }"><span class="text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.title}`">
                <MenuItem :icon="Eye" @select="openId = row.id">View details</MenuItem>
                <MenuItem v-if="failed(row)" :icon="TriangleAlert" @select="openId = row.id">View Meta errors</MenuItem>
                <MenuItem :icon="Pencil" @select="edit(row)">Edit</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState :icon="Images" :title="filtered ? 'No artworks match these filters' : 'No artworks yet'" :body="filtered ? 'Try clearing a filter or searching for something else.' : 'Upload finished pieces to build the gallery customers see.'" />
        </template>
    </DataTable>

    <ArtworkDetailSheet :id="openId" @close="openId = null" @edit="edit" @delete="remove" />
    <ArtworkFormSheet v-model:open="form.open" :artwork="form.artwork" :payment-id="form.paymentId" @saved="saved" />
</template>
