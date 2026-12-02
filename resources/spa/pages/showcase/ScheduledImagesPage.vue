<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { CalendarRange, GalleryHorizontal, ImageIcon, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useList } from '@/composables/useList';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Pagination from '@/components/data/Pagination.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DateInput from '@/components/ui/DateInput.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import LoadError from '@/components/ui/LoadError.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import ArtistCell from '@/components/showcase/ArtistCell.vue';
import PlanGate from '@/components/showcase/PlanGate.vue';
import ScheduledImageSheet from '@/components/showcase/ScheduledImageSheet.vue';
import { isManager, isPlanError, loadOptions, options, toOptions } from '@/lib/showcase/options';

/** Banners and carousel: one screen, an image grid with live / scheduled / expired date windows. */
const props = defineProps({ kind: { type: String, required: true } });

const COPY = {
    banner: {
        title: 'Banners',
        one: 'banner',
        path: '/showcase/banners',
        description: 'Promotional banners on the artist profile, shown during their date window.',
        empty: 'Add a wide banner to promote flash days, events or offers on the profile.',
        aspect: 'aspect-[2/1]',
        grid: 'sm:grid-cols-2 xl:grid-cols-3',
    },
    carousel: {
        title: 'Carousel',
        one: 'carousel image',
        path: '/showcase/carousel',
        description: 'Images rotating in the profile carousel, each with its own date window.',
        empty: 'Add images to the profile carousel. Each one shows during its date window.',
        aspect: 'aspect-[4/3]',
        grid: 'grid-cols-2 sm:grid-cols-3 xl:grid-cols-4',
    },
};
const c = computed(() => COPY[props.kind]);
const route = useRoute();
const router = useRouter();

const list = useList(() => c.value.path, { sort: '-createdAt', filters: { status: 'all', artistId: '', from: '', to: '' } });
const counts = computed(() => list.extra.counts ?? {});
const f = list.state.filters;
const filtered = computed(() => !!(list.state.q || f.status !== 'all' || f.artistId || f.from));
const planBlocked = computed(() => isPlanError(list.error));

const form = ref({ open: false, row: null });
const zoom = ref(null);
const images = computed(() => list.rows.filter((r) => r.imageUrl));

onMounted(() => {
    if (isManager.value) loadOptions();
    const { new: isNew, ...rest } = route.query;
    if (isNew === '1') {
        form.value = { open: true, row: null };
        router.replace({ query: rest }).catch(() => {});
    }
});

// Date filter (Blade: start date between the two days) only applies with both ends.
const range = ref({ from: f.from, to: f.to });
function applyRange() {
    const { from, to } = range.value;
    if ((from && to) || (!from && !to)) Object.assign(list.state.filters, { from: from || '', to: to || '' });
}
function clearRange() {
    range.value = { from: '', to: '' };
    applyRange();
}

async function remove(r) {
    if (!(await confirmAction({ title: `Delete this ${c.value.one}?`, description: "It's removed from the profile. This can't be undone.", confirmLabel: 'Delete', tone: 'danger' }))) return;
    try {
        const res = await api.delete(`${c.value.path}/${r.id}`);
        toast.success(res.message);
        list.reload();
    } catch (e) {
        toast.error(e.message);
    }
}
const STATUS = { live: ['Live', 'success'], scheduled: ['Scheduled', 'info'], expired: ['Expired', 'neutral'], undated: ['No dates', 'neutral'] };
</script>

<template>
    <PageHeader :title="c.title" :description="c.description">
        <template v-if="!planBlocked" #actions><Button @click="form = { open: true, row: null }"><Plus /> Add {{ c.one }}</Button></template>
    </PageHeader>

    <PlanGate v-if="planBlocked" :title="c.title" :message="list.error.message" />
    <template v-else>
        <ListToolbar>
            <Segmented
                v-model="list.state.filters.status"
                label="Status"
                :options="[
                    { value: 'all', label: 'All', count: counts.all },
                    { value: 'live', label: 'Live', count: counts.live },
                    { value: 'scheduled', label: 'Scheduled', count: counts.scheduled },
                    { value: 'expired', label: 'Expired', count: counts.expired },
                ]"
            />
            <SearchBox v-model="list.state.q" :placeholder="isManager ? 'Search artist or description' : 'Search description'" />
            <FilterSelect v-if="isManager" v-model="list.state.filters.artistId" label="Artist" :options="toOptions(options.artists, 'name')" />
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Starts between">
                <span class="text-[13px] text-muted-foreground">Starts</span>
                <DateInput v-model="range.from" aria-label="Starts from" class="h-8 w-[9.5rem] text-[13px] sm:h-8" @update:model-value="applyRange" />
                <span class="text-muted-foreground">–</span>
                <DateInput v-model="range.to" aria-label="Starts until" :min="range.from || undefined" class="h-8 w-[9.5rem] text-[13px] sm:h-8" @update:model-value="applyRange" />
                <Button v-if="range.from || range.to" variant="ghost" size="icon-xs" aria-label="Clear dates" @click="clearRange"><X /></Button>
            </div>
        </ListToolbar>

        <div v-if="list.loading" :class="['grid gap-4', c.grid]" aria-busy="true">
            <div v-for="i in 6" :key="i" class="card overflow-hidden" :style="{ opacity: 1 - i * 0.1 }">
                <Skeleton :class="['w-full rounded-none', c.aspect]" />
                <div class="space-y-2 p-3"><Skeleton class="h-3 w-1/2" /><Skeleton class="h-3 w-1/3" /></div>
            </div>
        </div>
        <div v-else-if="list.error" class="card"><LoadError :error="list.error" @retry="list.reload()" /></div>
        <div v-else-if="!list.rows.length" class="card">
            <EmptyState :icon="kind === 'banner' ? ImageIcon : GalleryHorizontal" :title="filtered ? `No ${c.one}s match these filters` : `No ${c.one}s yet`" :body="filtered ? 'Try clearing a filter.' : c.empty" />
        </div>
        <div v-else :class="['transition-opacity duration-200', list.fetching && 'opacity-60']">
            <ul :class="['grid gap-4', c.grid]">
                <li v-for="(r, i) in list.rows" :key="r.id" class="card stagger group min-w-0 overflow-hidden" :style="{ '--i': i }">
                    <button type="button" :class="['relative block w-full overflow-hidden bg-muted', c.aspect]" :disabled="!r.imageUrl" aria-label="View full size" @click="zoom = images.indexOf(r)">
                        <img v-if="r.imageUrl" :src="r.imageUrl" alt="" loading="lazy" :class="['size-full object-cover transition-transform duration-500 group-hover:scale-105', r.status === 'expired' && 'grayscale-[60%]']" />
                        <span v-else class="grid size-full place-items-center text-xs text-muted-foreground">Image file not found</span>
                        <span class="absolute left-2 top-2"><Badge :tone="STATUS[r.status][1]" :dot="r.status !== 'undated'">{{ STATUS[r.status][0] }}</Badge></span>
                    </button>
                    <div class="flex items-start gap-2 p-3">
                        <div class="min-w-0 flex-1 space-y-1">
                            <ArtistCell v-if="isManager" :artist="r.artist" />
                            <p class="tabular flex items-center gap-1.5 text-[13px] text-muted-foreground">
                                <CalendarRange class="size-3.5 shrink-0" />
                                {{ r.fromDate ? `${fmtDate(r.fromDate)} – ${fmtDate(r.toDate)}` : 'No dates' }}
                            </p>
                            <p v-if="r.description" class="line-clamp-2 break-words text-[13px]">{{ r.description }}</p>
                        </div>
                        <RowMenu label="Actions">
                            <MenuItem :icon="Pencil" @select="form = { open: true, row: r }">Edit</MenuItem>
                            <MenuSeparator />
                            <MenuItem :icon="Trash2" tone="danger" @select="remove(r)">Delete</MenuItem>
                        </RowMenu>
                    </div>
                </li>
            </ul>
            <div v-if="list.meta && list.meta.total > 0" class="card mt-4 overflow-hidden">
                <Pagination :meta="list.meta" @page="list.setPage" @page-size="list.setPageSize" />
            </div>
        </div>
    </template>

    <Lightbox v-model:index="zoom" :images="images.map((r) => r.imageUrl)" :alt="c.title" />
    <ScheduledImageSheet v-model:open="form.open" :kind="kind" :row="form.row" @saved="list.reload()" />
</template>
