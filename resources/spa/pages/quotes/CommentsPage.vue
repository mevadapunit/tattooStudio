<script setup>
import { computed, ref } from 'vue';
import { ImageOff, MessageCircle, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { usePanel } from '@/lib/quotes';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/** Comments on artworks (Blade admin.allComment): ARTIST own artworks, SALES their artists', ADMIN all. */
const { multiArtist } = usePanel();
const list = useList('/comments', { sort: '-createdAt', filters: { artistId: '' } });
const artists = computed(() => (list.extra.artists ?? []).map((a) => ({ value: String(a.id), label: a.name })));

const columns = computed(() => [
    { key: 'comment', label: 'Comment', primary: true },
    { key: 'user', label: 'Commented by' },
    { key: 'artwork', label: 'Artwork' },
    ...(multiArtist.value ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'createdAt', label: 'Date', sortKey: 'createdAt' },
]);

const preview = ref(null);
const previewImages = ref([]);
function open(url) {
    previewImages.value = [url];
    preview.value = 0;
}
const deleting = ref(null);
async function remove(c) {
    if (!(await confirmAction({ title: 'Delete this comment?', description: "You won't be able to revert this.", confirmLabel: 'Delete', tone: 'danger' }))) return;
    deleting.value = c.id;
    try {
        toast.success((await api.delete(`/comments/${c.id}`)).message);
        list.reload();
    } catch (e) {
        toast.error(e.message);
    } finally {
        deleting.value = null;
    }
}
</script>

<template>
    <PageHeader title="Comments" :description="multiArtist ? 'What people say about your artists\' artworks.' : 'What people say about your artworks.'">
        <template #meta><span v-if="list.meta" class="tabular text-sm text-muted-foreground">({{ list.meta.total }})</span></template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search comment or name" />
        <FilterSelect v-if="multiArtist && artists.length" v-model="list.state.filters.artistId" label="Artist" :options="artists" />
    </ListToolbar>

    <DataTable :list="list" :columns="columns">
        <template #cell-comment="{ row }">
            <p class="max-w-xl whitespace-normal py-2 text-sm leading-relaxed">{{ row.comment || '—' }}</p>
        </template>
        <template #cell-user="{ row }">
            <div class="flex min-w-0 items-center gap-2.5">
                <UserAvatar :name="row.user?.name ?? '?'" :src="row.user?.avatarUrl" class="size-7 ring-0" />
                <div class="min-w-0">
                    <p class="truncate text-[13px] font-medium">{{ row.user?.username || row.user?.name || 'N/A' }}</p>
                    <p v-if="row.user?.username && row.user?.name" class="truncate text-xs text-muted-foreground">{{ row.user.name }}</p>
                </div>
            </div>
        </template>
        <template #cell-artwork="{ row }">
            <button v-if="row.artwork?.imageUrl" type="button" class="block overflow-hidden rounded-md border" :aria-label="`View ${row.artwork.title || 'artwork'}`" @click="open(row.artwork.imageUrl)">
                <img :src="row.artwork.imageUrl" :alt="row.artwork.title || 'Artwork'" class="size-12 object-cover" />
            </button>
            <span v-else class="grid size-12 place-items-center rounded-md border bg-muted text-muted-foreground"><ImageOff class="size-4" /></span>
        </template>
        <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artwork?.artist?.name ?? '—' }}</span></template>
        <template #cell-createdAt="{ row }"><span class="text-muted-foreground" :title="fmtDateTime(row.createdAt)">{{ fmtAgo(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <Button variant="ghost" size="icon-sm" :loading="deleting === row.id" aria-label="Delete comment" @click="remove(row)"><Trash2 class="text-danger" /></Button>
        </template>
        <template #empty>
            <EmptyState :icon="MessageCircle" :title="list.state.q ? `No comments match “${list.state.q}”` : 'No comments yet'" body="Comments people leave on artworks show up here." />
        </template>
    </DataTable>
    <Lightbox v-model:index="preview" :images="previewImages" alt="Artwork" />
</template>
