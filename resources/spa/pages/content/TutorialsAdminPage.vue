<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowDown, ArrowUp, Clock, Copy, Eye, GraduationCap, GripVertical, Info, Pencil, Plus, Trash2, Users } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { TM } from '@/lib/utils';
import { copyText } from '@/lib/content/tutorials';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import Sheet from '@/components/ui/Sheet.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import TutorialFormSheet from '@/components/content/TutorialFormSheet.vue';
import TutorialThumb from '@/components/content/TutorialThumb.vue';
import TutorialVideo from '@/components/content/TutorialVideo.vue';

const route = useRoute();
const router = useRouter();

const filters = reactive({ q: String(route.query.q ?? ''), category: String(route.query.category ?? '') });
const rows = ref([]);
const total = ref(0);
const categories = ref([]);
const loading = ref(true);
const fetching = ref(false);
const error = ref(null);
const filtered = computed(() => Boolean(filters.q.trim() || filters.category));

let seq = 0;
async function load() {
    const mine = ++seq;
    fetching.value = true;
    error.value = null;
    try {
        const res = await api.get('/content/admin/tutorials', { q: filters.q.trim() || undefined, category: filters.category || undefined });
        if (mine !== seq) return;
        rows.value = res.data;
        total.value = res.total;
        categories.value = res.categories;
    } catch (e) {
        if (mine === seq) error.value = e;
    } finally {
        if (mine === seq) {
            loading.value = false;
            fetching.value = false;
        }
    }
}
let timer = null;
watch(() => filters.q, () => {
    clearTimeout(timer);
    timer = setTimeout(load, 300);
});
watch(() => filters.category, load);
watch(filters, () => {
    const query = { ...route.query, q: filters.q || undefined, category: filters.category || undefined };
    router.replace({ query }).catch(() => {});
});
load();

// ---- create / edit / preview (also opened from old Blade URLs: ?new=1, ?edit=<id>, ?preview=<id>)
const formOpen = ref(false);
const editing = ref(null);
const preview = ref(null);
const previewOpen = computed({ get: () => Boolean(preview.value), set: (v) => !v && (preview.value = null) });
const nextSort = computed(() => (rows.value.length && !filtered.value ? Math.max(...rows.value.map((r) => r.sort)) + 1 : 0));

function openForm(t = null) {
    editing.value = t;
    formOpen.value = true;
}
async function fromQuery() {
    const { new: isNew, edit, preview: pv, ...rest } = route.query;
    if (!isNew && !edit && !pv) return;
    router.replace({ query: rest }).catch(() => {});
    if (isNew) return openForm();
    try {
        const t = await api.get(`/content/admin/tutorials/${encodeURIComponent(edit || pv)}`);
        if (edit) openForm(t);
        else preview.value = t;
    } catch (e) {
        toast.error(e.message);
    }
}
fromQuery();

// ---- reorder (drag & drop on desktop, Move up / down everywhere)
const canReorder = computed(() => !filtered.value && rows.value.length > 1);
const saving = ref(false);
const dragId = ref(null);
const drop = ref(null);

async function commitMove(from, to) {
    if (from === to || to < 0 || to >= rows.value.length) return;
    const t = rows.value[from];
    if (!(await confirmAction({ title: `Move “${t.title}” to position ${to + 1}?`, description: 'The new order is saved right away. Artists and sales watch tutorials in this order.', confirmLabel: 'Move' }))) return;
    const prev = rows.value;
    const next = prev.slice();
    const [item] = next.splice(from, 1);
    next.splice(to, 0, item);
    rows.value = next.map((r, i) => ({ ...r, position: i + 1, sort: i }));
    saving.value = true;
    try {
        const res = await api.post('/content/admin/tutorials/reorder', { ids: next.map((r) => r.id) });
        toast.success(res.message);
    } catch (e) {
        rows.value = prev;
        toast.error(e.message);
    } finally {
        saving.value = false;
    }
}
function onDragOver(e, i) {
    if (!canReorder.value || dragId.value === null) return;
    e.preventDefault();
    const rect = e.currentTarget.getBoundingClientRect();
    const after = e.clientY > rect.top + rect.height / 2;
    if (drop.value?.index !== i || drop.value.after !== after) drop.value = { index: i, after };
}
function onDrop() {
    if (dragId.value === null || !drop.value) return;
    const from = rows.value.findIndex((r) => r.id === dragId.value);
    let to = drop.value.after ? drop.value.index + 1 : drop.value.index;
    if (from < to) to -= 1;
    dragId.value = null;
    drop.value = null;
    commitMove(from, to);
}

async function copyLink(t) {
    const url = `${window.location.origin}${TM.base}/studio/tutorials/${t.id}`;
    try {
        await copyText(url);
        toast.success('Link copied', { description: url });
    } catch {
        toast.error("Couldn't copy the link");
    }
}

async function remove(t) {
    if (!(await confirmAction({ title: `Delete “${t.title}”?`, description: "This can't be undone.", confirmLabel: 'Delete tutorial', tone: 'danger' }))) return;
    try {
        const res = await api.delete(`/content/admin/tutorials/${t.id}`);
        toast.success(res.message);
        if (preview.value?.id === t.id) preview.value = null;
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
function clear() {
    filters.q = '';
    filters.category = '';
}
const kindLabel = (k) => (k === 'video' ? 'Uploaded video' : k === 'embed' ? 'Video link' : 'No video');
</script>

<template>
    <PageHeader title="Tutorials" description="Training videos artists and sales watch in order. Drag to change the order.">
        <template #actions>
            <Button @click="openForm()"><Plus /> Add tutorial</Button>
        </template>
    </PageHeader>

    <ListToolbar>
        <SearchBox v-model="filters.q" placeholder="Search title, category, description" />
        <FilterSelect v-model="filters.category" label="Category" :options="categories.map((c) => ({ value: c, label: c }))" />
        <span v-if="filtered && rows.length > 1" class="inline-flex items-center gap-1.5 text-xs text-muted-foreground"><Info class="size-3.5" /> Clear the search and filters to reorder.</span>
    </ListToolbar>

    <div v-if="loading" class="card divide-y overflow-hidden" aria-busy="true">
        <div v-for="i in 6" :key="i" class="flex items-center gap-4 p-3" :style="{ opacity: 1 - i * 0.12 }">
            <Skeleton class="h-4 w-4" />
            <Skeleton class="aspect-video w-24 shrink-0 rounded-lg" />
            <div class="flex-1 space-y-2"><Skeleton class="h-3.5 w-1/3" /><Skeleton class="h-3 w-2/3" /></div>
        </div>
    </div>
    <div v-else-if="error" class="card"><LoadError :error="error" @retry="load" /></div>
    <div v-else-if="!rows.length" class="card">
        <EmptyState :icon="GraduationCap" :title="filtered ? 'No tutorials match your search' : 'No tutorials yet'" :body="filtered ? 'Try a different title or category.' : 'Add the first video to start building the learning path.'">
            <template #action>
                <Button v-if="filtered" variant="outline" size="sm" @click="clear">Clear filters</Button>
                <Button v-else @click="openForm()"><Plus /> Add tutorial</Button>
            </template>
        </EmptyState>
    </div>
    <ul v-else :class="['card divide-y overflow-hidden transition-opacity', (fetching || saving) && 'opacity-70']" @dragover="canReorder && $event.preventDefault()">
        <li
            v-for="(t, i) in rows"
            :key="t.id"
            :draggable="canReorder"
            :style="{ '--i': i }"
            :class="['stagger group relative flex items-center gap-3 bg-card p-3 transition-colors hover:bg-row-hover sm:gap-4', dragId === t.id && 'opacity-40']"
            @dragstart="(e) => { dragId = t.id; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(t.id)); }"
            @dragend="dragId = null; drop = null"
            @dragover="onDragOver($event, i)"
            @drop.prevent="onDrop"
        >
            <span v-if="dragId !== null && drop?.index === i && !drop.after" class="pointer-events-none absolute inset-x-2 -top-px z-10 h-0.5 rounded-full bg-primary" />
            <span v-if="dragId !== null && drop?.index === i && drop.after" class="pointer-events-none absolute inset-x-2 -bottom-px z-10 h-0.5 rounded-full bg-primary" />

            <span
                :class="['hidden shrink-0 text-muted-foreground/60 sm:block', canReorder ? 'cursor-grab group-hover:text-muted-foreground active:cursor-grabbing' : 'cursor-not-allowed opacity-40']"
                :title="canReorder ? 'Drag to reorder' : 'Clear filters to reorder'"
                aria-hidden="true"
            >
                <GripVertical class="size-4" />
            </span>
            <span class="tabular w-6 shrink-0 text-center text-[13px] font-semibold text-muted-foreground">{{ t.position }}</span>
            <button type="button" class="shrink-0 overflow-hidden rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary" :aria-label="`Preview ${t.title}`" @click="preview = t">
                <TutorialThumb :url="t.thumbnailUrl" class="aspect-video w-20 sm:w-28" icon-class="size-6" />
            </button>
            <div class="min-w-0 flex-1 space-y-1">
                <p class="truncate text-sm font-medium">{{ t.title }}</p>
                <p class="line-clamp-1 text-xs text-muted-foreground">{{ t.titleDescription || 'No description' }}</p>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                    <Badge :tone="t.category ? 'info' : 'neutral'">{{ t.category || 'N/A' }}</Badge>
                    <span class="inline-flex items-center gap-1"><Clock class="size-3" /> <span class="tabular">{{ t.videoDuration || '—' }}</span></span>
                    <span class="inline-flex items-center gap-1"><Users class="size-3" /> <span class="tabular">{{ t.completions }}</span> completed</span>
                    <span class="hidden sm:inline">{{ kindLabel(t.kind) }}</span>
                </div>
            </div>
            <div class="hidden shrink-0 items-center gap-1 md:flex">
                <Button variant="ghost" size="icon-sm" aria-label="Preview" title="Preview" @click="preview = t"><Eye /></Button>
                <Button variant="ghost" size="icon-sm" aria-label="Copy link" title="Copy artist link" @click="copyLink(t)"><Copy /></Button>
            </div>
            <RowMenu :label="`Actions for ${t.title}`">
                <MenuItem :icon="Eye" @select="preview = t">Preview</MenuItem>
                <MenuItem :icon="Copy" @select="copyLink(t)">Copy link</MenuItem>
                <MenuItem :icon="Pencil" @select="openForm(t)">Edit</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="ArrowUp" :disabled="!canReorder || i === 0" @select="commitMove(i, i - 1)">Move up</MenuItem>
                <MenuItem :icon="ArrowDown" :disabled="!canReorder || i === rows.length - 1" @select="commitMove(i, i + 1)">Move down</MenuItem>
                <MenuSeparator />
                <MenuItem :icon="Trash2" tone="danger" @select="remove(t)">Delete</MenuItem>
            </RowMenu>
        </li>
    </ul>
    <p v-if="!loading && !error && rows.length" class="mt-3 text-xs text-muted-foreground">
        <span class="tabular">{{ rows.length }}</span> of <span class="tabular">{{ total }}</span> tutorials
    </p>

    <TutorialFormSheet v-model:open="formOpen" :tutorial="editing" :categories="categories" :next-sort="nextSort" @saved="load" />

    <Sheet v-model:open="previewOpen" wide :title="preview?.title ?? 'Preview'" :description="preview?.category ?? null">
        <div v-if="preview" class="space-y-4">
            <TutorialVideo :kind="preview.kind" :video-url="preview.videoUrl" :link="preview.link" :title="preview.title" />
            <p v-if="preview.titleDescription" class="whitespace-pre-line text-sm text-muted-foreground">{{ preview.titleDescription }}</p>
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                <span class="inline-flex items-center gap-3">
                    <span class="inline-flex items-center gap-1"><Clock class="size-3.5" /> {{ preview.videoDuration || '—' }}</span>
                    <span class="tabular">Sort order {{ preview.sort }}</span>
                </span>
                <span class="flex gap-2">
                    <Button variant="outline" size="sm" @click="copyLink(preview)"><Copy /> Copy artist link</Button>
                    <Button variant="outline" size="sm" @click="openForm(preview); preview = null"><Pencil /> Edit</Button>
                </span>
            </div>
        </div>
    </Sheet>
</template>
